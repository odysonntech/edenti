<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductItem;
use Illuminate\Http\Request;

class DiscountController extends Controller
{
    /**
     * Gestión de descuentos automáticos para el Vendedor (recursos propios).
     */
    public function sellerIndex()
    {
        $user = auth()->user();
        $discounts = $user->discounts()->with(['product', 'productItem'])->latest()->paginate(15);
        $myProducts = $user->products()->with('items')->get();

        return view('seller.discounts.index', compact('discounts', 'myProducts'));
    }

    public function sellerStore(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_spend' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['nullable', 'exists:products,id'],
            'applies_to' => ['nullable', 'in:all,library_only,items_only'],
            'product_item_id' => ['nullable', 'exists:product_items,id'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($request->type === 'percentage' && (float) $request->value > 100) {
            return back()->withErrors(['value' => 'El porcentaje de descuento no puede superar el 100%.'])->withInput();
        }

        $productId = $request->product_id;
        $productItemId = $request->product_item_id;

        if ($productItemId) {
            $item = ProductItem::with('product')->findOrFail($productItemId);
            if ($item->product->user_id !== $user->id && ! $user->isAdmin()) {
                return back()->withErrors(['product_item_id' => 'Solo puedes crear descuentos para tus propios ítems.']);
            }
            $productId = $item->product_id;
        } elseif ($productId) {
            $owns = $user->products()->where('id', $productId)->exists();
            if (! $owns && ! $user->isAdmin()) {
                return back()->withErrors(['product_id' => 'Solo puedes crear descuentos para tus propios recursos.']);
            }
        }

        Discount::create([
            'user_id' => $user->id,
            'name' => trim($request->name),
            'type' => $request->type,
            'value' => $request->value,
            'min_spend' => $request->min_spend,
            'max_discount' => $request->max_discount,
            'usage_limit' => $request->usage_limit,
            'usage_limit_per_user' => $request->usage_limit_per_user,
            'product_id' => $productId,
            'applies_to' => $request->applies_to ?? 'all',
            'product_item_id' => $productItemId,
            'starts_at' => $request->starts_at,
            'expires_at' => $request->expires_at,
            'is_active' => true,
        ]);

        return back()->with('status', "Descuento '{$request->name}' creado y activado automáticamente.");
    }

    public function sellerToggle(Discount $discount)
    {
        $user = auth()->user();
        if ($discount->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $discount->is_active = ! $discount->is_active;
        $discount->save();

        $stateText = $discount->is_active ? 'activado' : 'pausado';

        return back()->with('status', "El descuento '{$discount->name}' ha sido {$stateText}.");
    }

    public function sellerDestroy(Discount $discount)
    {
        $user = auth()->user();
        if ($discount->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $name = $discount->name;
        $discount->delete();

        return back()->with('status', "El descuento '{$name}' fue eliminado.");
    }

    /**
     * Gestión de descuentos oficiales de la plataforma para el Administrador.
     */
    public function adminIndex()
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $discounts = Discount::with(['user', 'product', 'productItem', 'category'])->latest()->paginate(20);
        $products = Product::with('items')->get();
        $categories = Category::all();

        return view('admin.discounts', compact('discounts', 'products', 'categories'));
    }

    public function adminStore(Request $request)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_spend' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['nullable', 'exists:products,id'],
            'applies_to' => ['nullable', 'in:all,library_only,items_only'],
            'product_item_id' => ['nullable', 'exists:product_items,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($request->type === 'percentage' && (float) $request->value > 100) {
            return back()->withErrors(['value' => 'El porcentaje de descuento no puede superar el 100%.'])->withInput();
        }

        $productId = $request->product_id;
        $productItemId = $request->product_item_id;
        if ($productItemId) {
            $item = ProductItem::findOrFail($productItemId);
            $productId = $item->product_id;
        }

        Discount::create([
            'user_id' => auth()->id(),
            'name' => trim($request->name),
            'type' => $request->type,
            'value' => $request->value,
            'min_spend' => $request->min_spend,
            'max_discount' => $request->max_discount,
            'usage_limit' => $request->usage_limit,
            'usage_limit_per_user' => $request->usage_limit_per_user,
            'product_id' => $productId,
            'applies_to' => $request->applies_to ?? 'all',
            'product_item_id' => $productItemId,
            'category_id' => $request->category_id,
            'starts_at' => $request->starts_at,
            'expires_at' => $request->expires_at,
            'is_active' => true,
        ]);

        return back()->with('status', "Descuento oficial '{$request->name}' creado con éxito.");
    }
}
