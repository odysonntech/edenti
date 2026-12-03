<?php

namespace App\Http\Controllers;

use App\Models\CopyrightClaim;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserInteraction;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CreatorController extends Controller
{
    /**
     * Panel de Ventas e Ingresos del Creador
     */
    public function sales(Request $request)
    {
        $user = auth()->user();
        $query = Purchase::where('seller_id', $user->id)
            ->with(['product', 'productItem', 'buyer', 'discount'])
            ->latest();

        if ($request->filled('type')) {
            if ($request->type === 'items') {
                $query->whereNotNull('product_item_id');
            } elseif ($request->type === 'libraries') {
                $query->whereNull('product_item_id');
            }
        }

        $sales = $query->paginate(15)->withQueryString();

        // Métricas financieras y KPIs mediante agregaciones SQL
        $totals = Purchase::where('seller_id', $user->id)
            ->selectRaw('COUNT(*) as total_sales_count')
            ->selectRaw('COALESCE(SUM(seller_earnings), 0) as total_earnings')
            ->selectRaw('COALESCE(SUM(price_paid), 0) as total_gross')
            ->selectRaw('COALESCE(SUM(platform_fee), 0) as total_platform_fee')
            ->selectRaw('COALESCE(SUM(discount_amount), 0) as total_discounts_given')
            ->selectRaw('SUM(CASE WHEN discount_amount > 0 THEN 1 ELSE 0 END) as sales_with_discount_count')
            ->selectRaw('SUM(CASE WHEN product_item_id IS NULL THEN 1 ELSE 0 END) as library_sales_count')
            ->selectRaw('SUM(CASE WHEN product_item_id IS NOT NULL THEN 1 ELSE 0 END) as item_sales_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN product_item_id IS NULL THEN price_paid ELSE 0 END), 0) as library_gross')
            ->selectRaw('COALESCE(SUM(CASE WHEN product_item_id IS NOT NULL THEN price_paid ELSE 0 END), 0) as item_gross')
            ->first();

        $totalEarnings = (float) ($totals->total_earnings ?? 0);
        $totalGross = (float) ($totals->total_gross ?? 0);
        $totalPlatformFee = (float) ($totals->total_platform_fee ?? 0);
        $totalSalesCount = (int) ($totals->total_sales_count ?? 0);
        $librarySalesCount = (int) ($totals->library_sales_count ?? 0);
        $itemSalesCount = (int) ($totals->item_sales_count ?? 0);

        $libraryGross = (float) ($totals->library_gross ?? 0);
        $itemGross = (float) ($totals->item_gross ?? 0);

        // Saldos separados
        $wallet = $user->getWallet();
        $earningsBalance = (float) ($wallet->earnings_balance ?? 0);
        $creditsBalance = (float) ($wallet->balance ?? 0);

        // Total transferido de ganancias a créditos
        $totalConverted = abs((float) $wallet->transactions()
            ->where('type', 'withdrawal')
            ->where('description', 'like', '%Transferencia de Ganancias%')
            ->sum('amount'));

        // KPIs de Rendimiento
        $averageOrderValue = $totalSalesCount > 0 ? round($totalGross / $totalSalesCount, 2) : 0.00;
        $averageEarningsPerSale = $totalSalesCount > 0 ? round($totalEarnings / $totalSalesCount, 2) : 0.00;

        // Descuentos aplicados
        $salesWithDiscountCount = (int) ($totals->sales_with_discount_count ?? 0);
        $totalDiscountsGiven = (float) ($totals->total_discounts_given ?? 0);

        // Rendimiento Mes en curso vs Mes anterior
        $now = now();
        $thisMonthStats = Purchase::where('seller_id', $user->id)
            ->whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(seller_earnings), 0) as earnings, COALESCE(SUM(price_paid), 0) as gross')
            ->first();
        $thisMonthEarnings = (float) ($thisMonthStats->earnings ?? 0);
        $thisMonthGross = (float) ($thisMonthStats->gross ?? 0);
        $thisMonthCount = (int) ($thisMonthStats->total_count ?? 0);

        $lastMonth = now()->subMonth();
        $lastMonthEarnings = (float) Purchase::where('seller_id', $user->id)
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->sum('seller_earnings');

        // Top 3 Recursos más vendidos (agregación SQL)
        $topProductRows = Purchase::where('seller_id', $user->id)
            ->select('product_id')
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(seller_earnings), 0) as earnings')
            ->groupBy('product_id')
            ->orderByDesc('earnings')
            ->limit(3)
            ->get();

        $productsById = Product::whereIn('id', $topProductRows->pluck('product_id')->filter())->get()->keyBy('id');

        $topProducts = $topProductRows->map(function ($row) use ($productsById) {
            $product = $productsById->get($row->product_id);

            return [
                'title' => $product ? $product->title : 'Librería eliminada',
                'cover_url' => $product ? $product->cover_url : null,
                'count' => (int) $row->sales_count,
                'earnings' => (float) $row->earnings,
            ];
        });

        $commissionPercentLabel = PlatformSetting::formattedCommissionPercent();
        $minWithdrawalAmount = PlatformSetting::minWithdrawalAmount();

        $dailyEarnings = collect(range(6, 0))->map(function (int $daysAgo) use ($user) {
            $date = now()->subDays($daysAgo);
            $row = Purchase::where('seller_id', $user->id)
                ->whereDate('created_at', $date->toDateString())
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(seller_earnings), 0) as earnings, COALESCE(SUM(price_paid), 0) as gross')
                ->first();

            return [
                'label' => $date->translatedFormat('d M'),
                'count' => (int) ($row->cnt ?? 0),
                'earnings' => (float) ($row->earnings ?? 0),
                'gross' => (float) ($row->gross ?? 0),
            ];
        })->values();

        $libraryAnalytics = $this->buildLibraryAnalytics($user);

        return view('creator.sales', compact(
            'sales',
            'totalEarnings',
            'totalGross',
            'totalPlatformFee',
            'totalSalesCount',
            'librarySalesCount',
            'itemSalesCount',
            'libraryGross',
            'itemGross',
            'earningsBalance',
            'creditsBalance',
            'totalConverted',
            'averageOrderValue',
            'averageEarningsPerSale',
            'salesWithDiscountCount',
            'totalDiscountsGiven',
            'thisMonthEarnings',
            'thisMonthGross',
            'thisMonthCount',
            'lastMonthEarnings',
            'topProducts',
            'commissionPercentLabel',
            'minWithdrawalAmount',
            'dailyEarnings',
            'libraryAnalytics'
        ));
    }

    /**
     * Exportar historial de ventas del creador a CSV (UTF-8)
     */
    public function exportSales(): StreamedResponse
    {
        $user = auth()->user();
        $filename = 'edenti-mis-ventas-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Fecha', 'Tipo', 'Recurso', 'Comprador', 'Precio Bruto (USD)', 'Comision (USD)', 'Ganancia Neta (USD)', 'Estado']);

            Purchase::where('seller_id', $user->id)
                ->with(['buyer', 'product', 'productItem'])
                ->latest()
                ->chunk(200, function ($purchases) use ($out) {
                    foreach ($purchases as $p) {
                        fputcsv($out, [
                            $p->id,
                            $p->created_at?->format('Y-m-d H:i:s'),
                            $p->product_item_id ? 'Item' : 'Libreria',
                            $p->product_item_id ? ($p->productItem?->title ?? 'Item') : ($p->product?->title ?? 'Libreria'),
                            $p->buyer?->name ?? 'Comprador',
                            number_format((float) $p->price_paid, 2, '.', ''),
                            number_format((float) $p->platform_fee, 2, '.', ''),
                            number_format((float) $p->seller_earnings, 2, '.', ''),
                            $p->status,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Gestión de Recursos y Librerías del Creador
     */
    public function libraries(Request $request)
    {
        $user = auth()->user();
        $query = $user->products()->with(['category', 'subcategory', 'items'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $products = $query->paginate(12)->withQueryString();
        $libraryAnalytics = $this->buildLibraryAnalytics($user);

        return view('creator.libraries', compact('products', 'libraryAnalytics'));
    }

    /**
     * Analítica avanzada por librería: vistas, reproducciones de preview, ventas y conversión %.
     *
     * @return array{
     *     summary: array{total_views: int, total_previews: int, total_sales: int, avg_preview_rate: float, avg_conversion_rate: float},
     *     by_product: array<int, array{product_id: int, title: string, cover_url: string, views: int, previews: int, sales: int, earnings: float, preview_rate: float, conversion_rate: float}>
     * }
     */
    private function buildLibraryAnalytics(User $user): array
    {
        $products = $user->products()->select(['id', 'title', 'cover_image_path', 'sales_count'])->latest()->get();
        $productIds = $products->pluck('id')->all();

        if (empty($productIds)) {
            return [
                'summary' => [
                    'total_views' => 0,
                    'total_previews' => 0,
                    'total_sales' => 0,
                    'avg_preview_rate' => 0.0,
                    'avg_conversion_rate' => 0.0,
                ],
                'by_product' => [],
            ];
        }

        $viewsByProduct = [];
        $previewsByProduct = [];

        if (Schema::hasTable('user_interactions')) {
            $viewsByProduct = UserInteraction::where('interactable_type', Product::class)
                ->whereIn('interactable_id', $productIds)
                ->where('event', UserInteraction::EVENT_VIEW)
                ->selectRaw('interactable_id, COUNT(*) as cnt')
                ->groupBy('interactable_id')
                ->pluck('cnt', 'interactable_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            $directPreviews = UserInteraction::where('interactable_type', Product::class)
                ->whereIn('interactable_id', $productIds)
                ->where('event', UserInteraction::EVENT_PREVIEW)
                ->selectRaw('interactable_id, COUNT(*) as cnt')
                ->groupBy('interactable_id')
                ->pluck('cnt', 'interactable_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            $itemToProduct = ProductItem::whereIn('product_id', $productIds)
                ->pluck('product_id', 'id')
                ->all();

            $itemPreviews = [];
            if (! empty($itemToProduct)) {
                $itemPreviewRows = UserInteraction::where('interactable_type', ProductItem::class)
                    ->whereIn('interactable_id', array_keys($itemToProduct))
                    ->where('event', UserInteraction::EVENT_PREVIEW)
                    ->selectRaw('interactable_id, COUNT(*) as cnt')
                    ->groupBy('interactable_id')
                    ->pluck('cnt', 'interactable_id')
                    ->all();

                foreach ($itemPreviewRows as $itemId => $cnt) {
                    $pid = $itemToProduct[$itemId] ?? null;
                    if ($pid) {
                        $itemPreviews[$pid] = ($itemPreviews[$pid] ?? 0) + (int) $cnt;
                    }
                }
            }

            foreach ($productIds as $pid) {
                $previewsByProduct[$pid] = ($directPreviews[$pid] ?? 0) + ($itemPreviews[$pid] ?? 0);
            }
        }

        $salesRows = Purchase::where('seller_id', $user->id)
            ->whereIn('product_id', $productIds)
            ->selectRaw('product_id, COUNT(*) as sales_cnt, COALESCE(SUM(seller_earnings), 0) as total_earnings')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $byProduct = [];
        $totalViews = 0;
        $totalPreviews = 0;
        $totalSales = 0;

        foreach ($products as $product) {
            $views = (int) ($viewsByProduct[$product->id] ?? 0);
            $previews = (int) ($previewsByProduct[$product->id] ?? 0);
            $sales = (int) ($salesRows->get($product->id)->sales_cnt ?? 0);
            $earnings = (float) ($salesRows->get($product->id)->total_earnings ?? 0.0);

            $previewRate = $views > 0 ? round(min(100.0, ($previews / $views) * 100), 1) : 0.0;
            $conversionRate = $views > 0 ? round(min(100.0, ($sales / $views) * 100), 1) : 0.0;

            $totalViews += $views;
            $totalPreviews += $previews;
            $totalSales += $sales;

            $byProduct[$product->id] = [
                'product_id' => $product->id,
                'title' => $product->title,
                'cover_url' => $product->cover_url,
                'views' => $views,
                'previews' => $previews,
                'sales' => $sales,
                'earnings' => $earnings,
                'preview_rate' => $previewRate,
                'conversion_rate' => $conversionRate,
            ];
        }

        return [
            'summary' => [
                'total_views' => $totalViews,
                'total_previews' => $totalPreviews,
                'total_sales' => $totalSales,
                'avg_preview_rate' => $totalViews > 0 ? round(min(100.0, ($totalPreviews / $totalViews) * 100), 1) : 0.0,
                'avg_conversion_rate' => $totalViews > 0 ? round(min(100.0, ($totalSales / $totalViews) * 100), 1) : 0.0,
            ],
            'by_product' => $byProduct,
        ];
    }

    /**
     * Alternar visibilidad de una librería (Publicar / Ocultar)
     */
    public function toggleVisibility(Product $product)
    {
        $user = auth()->user();
        if ($product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($product->isBlocked()) {
            return back()->withErrors(['error' => 'No puedes cambiar la visibilidad de una librería bloqueada por moderación.']);
        }

        $newStatus = $product->status === 'published' ? 'hidden' : 'published';
        $product->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 'published' ? 'publicada y visible en el marketplace' : 'oculta para los compradores';

        return back()->with('status', "La librería '{$product->title}' ahora está {$statusLabel}.");
    }

    /**
     * Centro de Reclamaciones de Derechos y Apelaciones
     */
    public function claims()
    {
        $user = auth()->user();

        // Reclamaciones recibidas contra productos o ítems del creador
        $userProductIds = $user->products()->pluck('id');
        $receivedClaims = CopyrightClaim::whereIn('product_id', $userProductIds)
            ->with(['product', 'productItem', 'user'])
            ->latest()
            ->get();

        // Reclamaciones que el usuario ha presentado contra otros
        $submittedClaims = CopyrightClaim::where('user_id', $user->id)
            ->with(['product', 'productItem'])
            ->latest()
            ->get();

        return view('creator.claims', compact('receivedClaims', 'submittedClaims'));
    }

    /**
     * Enviar apelación / contra-notificación ante una reclamación de derechos
     */
    public function submitAppeal(Request $request, CopyrightClaim $claim)
    {
        $user = auth()->user();
        if ($claim->product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'counter_claim_text' => ['required', 'string', 'min:30', 'max:4000'],
            'appeal_evidence' => ['nullable', 'file', 'mimes:pdf,jpg,png,jpeg,zip,mp3,wav', 'max:20480'],
        ]);

        $evidencePath = $claim->counter_claim_evidence_path;
        if ($request->hasFile('appeal_evidence')) {
            $evidencePath = $request->file('appeal_evidence')->store('claims/appeals', 'local');
        }

        $claim->update([
            'status' => 'counter_claimed',
            'counter_claim_text' => $request->counter_claim_text,
            'counter_claim_evidence_path' => $evidencePath,
            'counter_claim_submitted_at' => now(),
        ]);

        // Notificar al creador
        NotificationService::send(
            $user,
            'appeal',
            'Apelación Enviada',
            "Tu apelación sobre la reclamación #{$claim->id} ('{$claim->original_work_title}') ha sido enviada al equipo de moderación.",
            route('creator.claims'),
            'scale'
        );

        return back()->with('status', 'Tu apelación y alegatos han sido remitidos formalmente a la administración.');
    }
}
