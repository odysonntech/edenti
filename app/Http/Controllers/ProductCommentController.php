<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductComment;
use App\Models\UserInteraction;
use App\Services\ApinatorService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductCommentController extends Controller
{
    /**
     * Publicar un comentario o reseña en una librería (con broadcast en tiempo real vía Apinator).
     */
    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $user = auth()->user();

        if (! $product->isPublished() && $product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'No puedes comentar en esta librería.');
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1500'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $isVerifiedBuyer = $user->hasPurchased($product->id);

        $comment = ProductComment::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'body' => trim($validated['body']),
            'rating' => $validated['rating'] ?? null,
        ]);

        $comment->load('user');
        UserInteraction::record($user, $request->session()->getId(), UserInteraction::EVENT_COMMENT, $product, [
            'rating' => $comment->rating,
        ]);

        $payload = [
            'id' => $comment->id,
            'product_id' => $product->id,
            'body' => $comment->body,
            'rating' => $comment->rating,
            'verified_buyer' => $isVerifiedBuyer,
            'created_at_human' => $comment->created_at->diffForHumans(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'avatar_url' => $user->avatar_url,
                'profile_url' => $user->profile_url,
                'is_verified' => $user->isVerified(),
            ],
            'comments_count' => $product->comments()->count(),
        ];

        ApinatorService::publish(
            "product.{$product->id}",
            'comment.created',
            $payload
        );

        // Notificar al creador si alguien más comentó en su librería
        if ($product->user && $product->user_id !== $user->id) {
            NotificationService::send(
                $product->user,
                'comment',
                'Nuevo comentario en tu librería',
                "{$user->name} comentó en '{$product->title}': \"".mb_strimwidth($comment->body, 0, 80, '...').'"',
                route('marketplace.show', $product).'#comments-section',
                'message-square',
                ['product_id' => $product->id, 'comment_id' => $comment->id]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'comment' => $payload,
            ], 201);
        }

        return back()->with('status', __('Comentario publicado correctamente.'));
    }

    /**
     * Eliminar un comentario (autor, creador de la librería o administrador).
     */
    public function destroy(Request $request, ProductComment $comment): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $product = $comment->product;

        $canDelete = $comment->user_id === $user->id
            || ($product && $product->user_id === $user->id)
            || $user->isAdmin();

        if (! $canDelete) {
            abort(403, 'No tienes permiso para eliminar este comentario.');
        }

        $commentId = $comment->id;
        $productId = $comment->product_id;
        $comment->delete();

        $remainingCount = ProductComment::where('product_id', $productId)->count();

        ApinatorService::publish(
            "product.{$productId}",
            'comment.deleted',
            [
                'id' => $commentId,
                'product_id' => $productId,
                'comments_count' => $remainingCount,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'deleted_id' => $commentId,
                'comments_count' => $remainingCount,
            ]);
        }

        return back()->with('status', __('Comentario eliminado.'));
    }
}
