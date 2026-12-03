<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\SystemNotification;
use App\Models\UserInteraction;
use App\Services\ApinatorService;
use App\Services\NotificationService;
use App\Services\SaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedProductController extends Controller
{
    /**
     * Página personal de "Guardados y Me gusta"
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $tab = $request->query('tab', 'saved');

        $savedProducts = Product::whereHas('savedBy', fn ($q) => $q->where('user_id', $user->id))
            ->where('status', 'published')
            ->with(['user', 'category'])
            ->latest()
            ->paginate(12, ['*'], 'saved_page')
            ->withQueryString();

        $savedItems = ProductItem::whereHas('savedBy', fn ($q) => $q->where('user_id', $user->id))
            ->where('status', 'published')
            ->whereHas('product', fn ($q) => $q->where('status', 'published'))
            ->with(['product.user', 'product.category'])
            ->latest()
            ->paginate(15, ['*'], 'saved_items_page')
            ->withQueryString();

        $likedProductIds = Like::where('user_id', $user->id)
            ->where('likeable_type', Product::class)
            ->latest()
            ->pluck('likeable_id');

        $likedProducts = Product::whereIn('id', $likedProductIds)
            ->where('status', 'published')
            ->with(['user', 'category'])
            ->latest()
            ->paginate(12, ['*'], 'liked_page')
            ->withQueryString();

        $likedItemIds = Like::where('user_id', $user->id)
            ->where('likeable_type', ProductItem::class)
            ->latest()
            ->pluck('likeable_id');

        $likedItems = ProductItem::whereIn('id', $likedItemIds)
            ->where('status', 'published')
            ->whereHas('product', fn ($q) => $q->where('status', 'published'))
            ->with(['product.user', 'product.category'])
            ->latest()
            ->paginate(15, ['*'], 'items_page')
            ->withQueryString();

        return view('saved.index', compact('tab', 'savedProducts', 'savedItems', 'likedProducts', 'likedItems'));
    }

    /**
     * Alternar guardado (bookmark) de una librería con sincronización en tiempo real vía Apinator.
     */
    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        if (! $product->isPublished() && $product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Esta librería no está disponible.');
        }

        $result = SaveService::toggleProduct($user, $product);
        $saved = $result['saved'];
        $savesCount = $result['saves_count'];

        if ($saved) {
            UserInteraction::record($user, $request->session()->getId(), UserInteraction::EVENT_SAVE, $product);
        }

        if ($saved && $product->user && $product->user_id !== $user->id) {
            $alreadyNotified = SystemNotification::where('user_id', $product->user_id)
                ->where('type', 'save')
                ->where('data->actor_id', $user->id)
                ->where('data->product_id', $product->id)
                ->where(function ($q) {
                    $q->whereNull('data->target_type')
                        ->orWhere('data->target_type', 'product');
                })
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();

            if (! $alreadyNotified) {
                NotificationService::send(
                    $product->user,
                    'save',
                    '¡Guardaron tu librería!',
                    "{$user->name} guardó tu librería '{$product->title}'.",
                    route('marketplace.show', $product),
                    'bookmark',
                    [
                        'actor_id' => $user->id,
                        'product_id' => $product->id,
                        'target_type' => 'product',
                    ]
                );
            }
        }

        ApinatorService::publish(
            ["product.{$product->id}", ApinatorService::SYSTEM_CHANNEL],
            'save.updated',
            [
                'target_type' => 'product',
                'target_id' => $product->id,
                'product_id' => $product->id,
                'saves_count' => $savesCount,
                'actor_id' => $user->id,
                'saved' => $saved,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'saved' => $saved,
                'saves_count' => $savesCount,
            ]);
        }

        return back()->with('status', $saved ? __('Librería guardada en tu lista.') : __('Librería removida de tus guardados.'));
    }

    /**
     * Alternar guardado (bookmark) de un ítem individual con sincronización en tiempo real vía Apinator.
     */
    public function toggleItem(Request $request, ProductItem $item): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $product = $item->product;

        if ((! $item->isPublished() || ! $product || ! $product->isPublished()) && $product?->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Este ítem no está disponible.');
        }

        $result = SaveService::toggleItem($user, $item);
        $saved = $result['saved'];
        $savesCount = $result['saves_count'];

        if ($saved && $product && $product->user && $product->user_id !== $user->id) {
            $alreadyNotified = SystemNotification::where('user_id', $product->user_id)
                ->where('type', 'save')
                ->where('data->actor_id', $user->id)
                ->where('data->item_id', $item->id)
                ->where('data->target_type', 'item')
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();

            if (! $alreadyNotified) {
                NotificationService::send(
                    $product->user,
                    'save',
                    '¡Guardaron tu ítem!',
                    "{$user->name} guardó tu ítem '{$item->title}' ({$product->title}).",
                    route('marketplace.show', $product),
                    'bookmark',
                    [
                        'actor_id' => $user->id,
                        'product_id' => $product->id,
                        'item_id' => $item->id,
                        'target_type' => 'item',
                    ]
                );
            }
        }

        if ($product) {
            ApinatorService::publish(
                ["product.{$product->id}", ApinatorService::SYSTEM_CHANNEL],
                'save.updated',
                [
                    'target_type' => 'item',
                    'target_id' => $item->id,
                    'product_id' => $product->id,
                    'saves_count' => $savesCount,
                    'actor_id' => $user->id,
                    'saved' => $saved,
                ]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'saved' => $saved,
                'saves_count' => $savesCount,
            ]);
        }

        return back()->with('status', $saved ? __('Ítem guardado en tu lista.') : __('Ítem removido de tus guardados.'));
    }
}
