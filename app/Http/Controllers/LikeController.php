<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductItem;
use App\Models\SystemNotification;
use App\Models\UserInteraction;
use App\Services\ApinatorService;
use App\Services\LikeService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    /**
     * Alternar "Me gusta" en una librería.
     */
    public function toggleProduct(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        if (! $product->isPublished() && $product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Esta librería no está disponible.');
        }

        $result = LikeService::toggle($user, $product);

        if ($result['liked']) {
            UserInteraction::record($user, $request->session()->getId(), UserInteraction::EVENT_LIKE, $product);
        }

        if ($result['liked'] && $product->user && $product->user_id !== $user->id) {
            $alreadyNotified = SystemNotification::where('user_id', $product->user_id)
                ->where('type', 'like')
                ->where('data->actor_id', $user->id)
                ->where('data->product_id', $product->id)
                ->where('data->target_type', 'product')
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();

            if (! $alreadyNotified) {
                NotificationService::send(
                    $product->user,
                    'like',
                    '¡Nuevo Me gusta!',
                    "{$user->name} le dio me gusta a tu librería '{$product->title}'.",
                    route('marketplace.show', $product),
                    'heart',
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
            'like.updated',
            [
                'target_type' => 'product',
                'target_id' => $product->id,
                'product_id' => $product->id,
                'likes_count' => $result['likes_count'],
                'actor_id' => $user->id,
                'liked' => $result['liked'],
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'liked' => $result['liked'],
                'likes_count' => $result['likes_count'],
            ]);
        }

        return back();
    }

    /**
     * Alternar "Me gusta" en un ítem individual de una librería.
     */
    public function toggleItem(Request $request, ProductItem $item): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $product = $item->product;

        if ((! $item->isPublished() || ! $product || ! $product->isPublished()) && $product?->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Este ítem no está disponible.');
        }

        $result = LikeService::toggle($user, $item);

        if ($result['liked']) {
            UserInteraction::record($user, $request->session()->getId(), UserInteraction::EVENT_LIKE, $item);
        }

        if ($result['liked'] && $product && $product->user && $product->user_id !== $user->id) {
            $alreadyNotified = SystemNotification::where('user_id', $product->user_id)
                ->where('type', 'like')
                ->where('data->actor_id', $user->id)
                ->where('data->item_id', $item->id)
                ->where('data->target_type', 'item')
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();

            if (! $alreadyNotified) {
                NotificationService::send(
                    $product->user,
                    'like',
                    '¡Nuevo Me gusta en tu ítem!',
                    "{$user->name} le dio me gusta a '{$item->title}' ({$product->title}).",
                    route('marketplace.show', $product),
                    'heart',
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
                'like.updated',
                [
                    'target_type' => 'item',
                    'target_id' => $item->id,
                    'product_id' => $product->id,
                    'likes_count' => $result['likes_count'],
                    'actor_id' => $user->id,
                    'liked' => $result['liked'],
                ]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'liked' => $result['liked'],
                'likes_count' => $result['likes_count'],
            ]);
        }

        return back();
    }
}
