<?php

namespace App\Http\Controllers;

use App\Models\DiscountUsage;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\UserInteraction;
use App\Services\DiscountService;
use App\Services\NotificationService;
use App\Support\MediaStorage;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PurchaseController extends Controller
{
    /**
     * Comprar un producto usando el saldo de la billetera con descuentos automáticos
     */
    public function buy(Request $request, Product $product)
    {
        $buyer = auth()->user();

        if ($product->isBlocked()) {
            return back()->withErrors(['error' => 'Esta librería ha sido bloqueada por moderación y no está disponible para su compra.']);
        }

        if (! $product->isPublished()) {
            return back()->withErrors(['error' => 'Esta librería no está disponible para compra actualmente.']);
        }

        if ($buyer->id === $product->user_id) {
            return back()->withErrors(['error' => 'No puedes comprar tu propio recurso.']);
        }

        if ($buyer->hasPurchased($product->id)) {
            return redirect()->route('library.index')->with('status', 'Ya posees este producto en tu librería.');
        }

        $wallet = $buyer->getWallet();

        try {
            $alreadyOwned = false;

            DB::transaction(function () use ($buyer, $wallet, $product, &$alreadyOwned) {
                // Bloquear compras previas del comprador sobre este producto para prevenir compras duplicadas concurrentes
                $existingPurchase = Purchase::where('buyer_id', $buyer->id)
                    ->where('product_id', $product->id)
                    ->whereNull('product_item_id')
                    ->lockForUpdate()
                    ->exists();

                if ($existingPurchase) {
                    $alreadyOwned = true;

                    return;
                }

                $originalPrice = (float) $product->price;
                $activeDiscount = DiscountService::bestForProduct($product, $buyer, true);
                $discount = $activeDiscount ? $activeDiscount['discount'] : null;
                $promoDiscountAmount = $activeDiscount ? (float) $activeDiscount['amount'] : 0.00;
                $priceAfterPromo = max(0.0, round($originalPrice - $promoDiscountAmount, 2));

                // Descuento dinámico «Completa el Pack»: acredita lo ya pagado por ítems sueltos de esta librería
                $bundleInfo = $product->getCompleteThePackCredit($buyer);
                $bundleCredit = $bundleInfo['eligible']
                    ? min($priceAfterPromo, (float) $bundleInfo['credit_amount'])
                    : 0.00;
                $bundleCredit = round($bundleCredit, 2);

                $discountAmount = round($promoDiscountAmount + $bundleCredit, 2);
                $finalPrice = max(0.0, round($priceAfterPromo - $bundleCredit, 2));

                $descriptionNotes = [];
                if ($discount) {
                    $descriptionNotes[] = "Descuento: {$discount->name}";
                }
                if ($bundleCredit > 0) {
                    $descriptionNotes[] = "Completa el Pack: -\${$bundleCredit} por {$bundleInfo['items_owned']} ítem(s) ya adquiridos";
                }
                $noteSuffix = ! empty($descriptionNotes) ? ' ('.implode(' · ', $descriptionNotes).')' : '';

                if ($finalPrice > 0) {
                    $wallet->debit(
                        $finalPrice,
                        'purchase',
                        "Compra de: {$product->title}{$noteSuffix}",
                        'PROD-'.$product->id
                    );
                }

                $platformFeeRate = PlatformSetting::commissionRate();
                $platformFee = round($finalPrice * $platformFeeRate, 2);
                $sellerEarnings = round($finalPrice - $platformFee, 2);

                $seller = $product->user;
                if ($seller && $sellerEarnings > 0) {
                    $sellerWallet = $seller->getWallet();
                    $sellerWallet->creditEarnings(
                        $sellerEarnings,
                        'sale_earnings',
                        "Venta de recurso: {$product->title}".($discountAmount > 0 ? ' (Descuento aplicado)' : ''),
                        'SALE-'.$product->id
                    );
                }

                $purchase = Purchase::create([
                    'buyer_id' => $buyer->id,
                    'seller_id' => $product->user_id,
                    'product_id' => $product->id,
                    'discount_id' => $discount?->id,
                    'price_paid' => $finalPrice,
                    'discount_amount' => $discountAmount,
                    'platform_fee' => $platformFee,
                    'seller_earnings' => $sellerEarnings,
                    'status' => 'completed',
                ]);

                if ($discount) {
                    DiscountUsage::create([
                        'discount_id' => $discount->id,
                        'user_id' => $buyer->id,
                        'purchase_id' => $purchase->id,
                        'discount_amount' => $discountAmount,
                    ]);

                    $discount->increment('times_used');
                    DiscountService::clearCache();
                }

                if ($seller) {
                    NotificationService::send(
                        $seller,
                        'sale',
                        '¡Nueva Venta de Librería!',
                        "Has vendido '{$product->title}'. Se acreditaron \${$sellerEarnings} créditos a tu cuenta.",
                        route('creator.sales'),
                        'coins',
                        ['purchase_id' => $purchase->id, 'type' => 'library']
                    );
                }

                $product->increment('sales_count');
                UserInteraction::record($buyer, request()->session()->getId(), UserInteraction::EVENT_PURCHASE, $product);
            });

            if ($alreadyOwned) {
                return redirect()->route('library.index')->with('status', 'Ya posees este producto en tu librería.');
            }

            return redirect()->route('library.index')->with('status', "¡Compra exitosa! Ya puedes descargar '{$product->title}'.");
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Librería del usuario con todos sus recursos comprados
     */
    public function myLibrary()
    {
        $user = auth()->user();
        $purchases = $user->purchases()->with(['product.user', 'product.category', 'productItem'])->latest()->paginate(12);

        return view('library.index', compact('purchases'));
    }

    /**
     * Descarga segura del archivo privado o generación dinámica de ZIP con todos los ítems de la librería
     */
    public function download(Product $product)
    {
        $user = auth()->user();

        if ($product->isBlocked() && ! $user->isAdmin()) {
            abort(403, 'Esta librería ha sido bloqueada por moderación y no puede descargarse.');
        }

        $authorized = $user->isAdmin() || $user->id === $product->user_id || $user->hasPurchased($product->id);

        if (! $authorized) {
            abort(403, 'No tienes permiso para descargar este archivo. Debes adquirirlo previamente.');
        }

        $diskName = $product->disk ?: 'local';
        $filePath = $product->download_file_path;

        if (! empty($filePath)) {
            if (($diskName === 'spaces' || $diskName === 's3') && MediaStorage::spacesConfigured()) {
                if (Storage::disk($diskName)->exists($filePath)) {
                    $temporaryUrl = Storage::disk($diskName)->temporaryUrl(
                        $filePath,
                        now()->addMinutes(15)
                    );

                    return redirect($temporaryUrl);
                }
            }

            if (Storage::disk('local')->exists($filePath)) {
                $extension = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'zip';
                $downloadFileName = Str::slug($product->title).'.'.$extension;

                return Storage::disk('local')->download($filePath, $downloadFileName);
            }
        }

        // Si la librería gestiona archivos por ítems individuales, empaquetar todos los ítems publicados en un ZIP temporal
        $items = $product->items()
            ->when(! $user->isAdmin() && $user->id !== $product->user_id, fn ($q) => $q->where('status', 'published'))
            ->get();

        if ($items->isEmpty()) {
            return back()->withErrors(['error' => 'Esta librería no contiene archivos descargables disponibles.']);
        }

        $tmpDir = storage_path('app/temp_zips');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }

        $zipPath = $tmpDir.DIRECTORY_SEPARATOR.'edenti-'.$product->id.'-'.Str::random(10).'.zip';
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors(['error' => 'No se pudo generar el paquete ZIP de descarga.']);
        }

        $addedFiles = 0;
        $usedNames = [];

        foreach ($items as $idx => $item) {
            if (empty($item->file_path)) {
                continue;
            }

            $stream = MediaStorage::readStream($item->file_path, $item->disk ?: 'local');
            if (! $stream) {
                continue;
            }

            $contents = stream_get_contents($stream);
            fclose($stream);

            if ($contents === false) {
                continue;
            }

            $baseName = $item->file_name ?: (Str::slug($item->title ?: 'item-'.($idx + 1)).'.'.(pathinfo($item->file_path, PATHINFO_EXTENSION) ?: 'bin'));
            $safeName = preg_replace('/[^A-Za-z0-9._ -]/', '_', $baseName) ?: ('item-'.($idx + 1));

            if (isset($usedNames[$safeName])) {
                $ext = pathinfo($safeName, PATHINFO_EXTENSION);
                $stem = pathinfo($safeName, PATHINFO_FILENAME);
                $usedNames[$safeName]++;
                $safeName = $stem.'_'.$usedNames[$safeName].($ext ? '.'.$ext : '');
            } else {
                $usedNames[$safeName] = 1;
            }

            $zip->addFromString($safeName, $contents);
            $addedFiles++;
        }

        $zip->close();

        if ($addedFiles === 0) {
            @unlink($zipPath);

            return back()->withErrors(['error' => 'Los archivos de esta librería no fueron encontrados en el servidor.']);
        }

        $downloadName = Str::slug($product->title ?: 'edenti-library').'.zip';

        return response()->download($zipPath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * Comprobante y certificado de licencia comercial de una compra
     */
    public function receipt(Purchase $purchase)
    {
        $user = auth()->user();

        if ($purchase->buyer_id !== $user->id && $purchase->seller_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'No tienes permiso para ver este comprobante.');
        }

        $purchase->load(['buyer', 'seller', 'product.category', 'productItem', 'discount']);

        return view('library.receipt', compact('purchase'));
    }

    /**
     * Descarga segura de un ítem individual de la librería
     */
    public function downloadItem(ProductItem $item)
    {
        $user = auth()->user();
        $product = $item->product;

        if ($item->isBlocked() && ! $user->isAdmin()) {
            abort(403, 'Este ítem ha sido bloqueado por el equipo de moderación debido a una reclamación o revisión.');
        }

        if ($product->isBlocked() && ! $user->isAdmin()) {
            abort(403, 'La librería de este ítem ha sido bloqueada por moderación.');
        }

        $authorized = $user->isAdmin() || $user->id === $product->user_id || $user->hasPurchasedItem($item->id);

        if (! $authorized) {
            abort(403, 'No tienes permiso para descargar este ítem. Debes adquirir el ítem o la librería previamente.');
        }

        $item->increment('downloads_count');

        $diskName = $item->disk ?: 'local';
        $filePath = $item->file_path;

        if (empty($filePath)) {
            return back()->withErrors(['error' => 'El archivo del ítem no fue encontrado en el servidor.']);
        }

        if (($diskName === 'spaces' || $diskName === 's3') && MediaStorage::spacesConfigured()) {
            if (Storage::disk($diskName)->exists($filePath)) {
                $temporaryUrl = Storage::disk($diskName)->temporaryUrl(
                    $filePath,
                    now()->addMinutes(15),
                    [
                        'ResponseContentDisposition' => 'attachment; filename="'.($item->file_name ?? basename($filePath)).'"',
                    ]
                );

                return redirect($temporaryUrl);
            }
        }

        if (Storage::disk('local')->exists($filePath)) {
            $downloadFileName = $item->file_name ?: (Str::slug($item->title).'.'.pathinfo($filePath, PATHINFO_EXTENSION));

            return Storage::disk('local')->download($filePath, $downloadFileName);
        }

        return back()->withErrors(['error' => 'El archivo del ítem no fue encontrado en el servidor.']);
    }

    /**
     * Compra de un ítem individual de la librería
     */
    public function buyItem(Request $request, ProductItem $item)
    {
        $buyer = auth()->user();
        $product = $item->product;

        if ($item->isBlocked() || $product->isBlocked()) {
            return back()->withErrors(['error' => 'Este ítem no está disponible para compra porque se encuentra bloqueado por moderación.']);
        }

        if (! $item->isPublished() || ! $product->isPublished()) {
            return back()->withErrors(['error' => 'Este ítem no se encuentra disponible para compra actualmente.']);
        }

        if ($buyer->id === $product->user_id) {
            return back()->withErrors(['error' => 'No puedes comprar un ítem de tu propia librería.']);
        }

        if ($buyer->hasPurchasedItem($item->id)) {
            return back()->with('status', 'Ya posees este ítem en tu cuenta.');
        }

        $wallet = $buyer->getWallet();

        try {
            $alreadyOwned = false;

            DB::transaction(function () use ($buyer, $wallet, $product, $item, &$alreadyOwned) {
                $existingPurchase = Purchase::where('buyer_id', $buyer->id)
                    ->where(function ($q) use ($product, $item) {
                        $q->where(function ($sub) use ($product) {
                            $sub->where('product_id', $product->id)->whereNull('product_item_id');
                        })->orWhere('product_item_id', $item->id);
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($existingPurchase) {
                    $alreadyOwned = true;

                    return;
                }

                $originalPrice = (float) $item->price;
                $activeDiscount = DiscountService::bestForItem($item, $buyer, true);
                $discount = $activeDiscount ? $activeDiscount['discount'] : null;
                $discountAmount = $activeDiscount ? (float) $activeDiscount['amount'] : 0.00;
                $finalPrice = max(0, round($originalPrice - $discountAmount, 2));

                if ($finalPrice > 0) {
                    $wallet->debit(
                        $finalPrice,
                        'purchase',
                        "Compra individual de ítem: {$item->title} ({$product->title})".($discount ? " (Descuento: {$discount->name})" : ''),
                        "ITEM-{$item->id}"
                    );

                    $platformFeeRate = PlatformSetting::commissionRate();
                    $platformFee = round($finalPrice * $platformFeeRate, 2);
                    $sellerEarnings = round($finalPrice - $platformFee, 2);

                    if ($product->user && $sellerEarnings > 0) {
                        $product->user->getWallet()->creditEarnings(
                            $sellerEarnings,
                            'sale_earnings',
                            "Venta de ítem: {$item->title} ({$product->title})".($discount ? ' (Descuento aplicado)' : ''),
                            "ITEM-{$item->id}"
                        );
                    }
                } else {
                    $platformFee = 0.00;
                    $sellerEarnings = 0.00;
                }

                $purchase = Purchase::create([
                    'buyer_id' => $buyer->id,
                    'seller_id' => $product->user_id,
                    'product_id' => $product->id,
                    'product_item_id' => $item->id,
                    'discount_id' => $discount?->id,
                    'price_paid' => $finalPrice,
                    'discount_amount' => $discountAmount,
                    'platform_fee' => $platformFee,
                    'seller_earnings' => $sellerEarnings,
                    'status' => 'completed',
                ]);

                if ($discount) {
                    DiscountUsage::create([
                        'discount_id' => $discount->id,
                        'user_id' => $buyer->id,
                        'purchase_id' => $purchase->id,
                        'discount_amount' => $discountAmount,
                    ]);

                    $discount->increment('times_used');
                    DiscountService::clearCache();
                }

                if ($product->user) {
                    NotificationService::send(
                        $product->user,
                        'sale',
                        '¡Nueva Venta de Ítem!',
                        "Has vendido el ítem '{$item->title}' ({$product->title}). Se acreditaron \${$sellerEarnings} créditos.",
                        route('creator.sales'),
                        'music',
                        ['purchase_id' => $purchase->id, 'type' => 'item']
                    );
                }

                $product->increment('sales_count');
                UserInteraction::record($buyer, request()->session()->getId(), UserInteraction::EVENT_PURCHASE, $product);
            });

            if ($alreadyOwned) {
                return back()->with('status', 'Ya posees este ítem en tu cuenta.');
            }

            return back()->with('status', "¡Has adquirido el ítem '{$item->title}' exitosamente! Ya puedes descargarlo.");
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
