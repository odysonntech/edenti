<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\UserInteraction;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeFeedController extends Controller
{
    public function __construct(
        private readonly RecommendationService $recommendations
    ) {}

    /**
     * Devuelve el siguiente bloque HTML para el scroll infinito del Home.
     */
    public function feed(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'type' => (string) $request->query('type', 'all'),
            'category' => (string) $request->query('category', 'all'),
            'price' => (string) $request->query('price', 'all'),
            'sort' => (string) $request->query('sort', 'for_you'),
            'q' => (string) $request->query('q', ''),
        ];

        $feed = $this->recommendations->homeFeed(
            auth()->user(),
            $request->session()->getId(),
            $filters,
            $page,
            12
        );

        $html = view('marketplace.partials.feed-cards', [
            'entries' => $feed['entries'],
        ])->render();

        return response()->json([
            'html' => $html,
            'has_more' => $feed['has_more'],
            'next_page' => $feed['next_page'],
            'total' => $feed['total'],
            'count' => count($feed['entries']),
            'profile_summary' => $feed['profile_summary'],
        ]);
    }

    /**
     * Registra una interacción implícita desde el frontend (ej. reproducir preview multimedia).
     */
    public function recordInteraction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'event' => ['required', 'string', 'in:view,preview,dislike,undo_dislike'],
            'target_type' => ['required', 'string', 'in:product,item,user'],
            'target_id' => ['required', 'integer', 'min:1'],
        ]);

        $target = match ($validated['target_type']) {
            'product' => Product::find($validated['target_id']),
            'item' => ProductItem::with('product')->find($validated['target_id']),
            'user' => User::find($validated['target_id']),
        };

        if (! $target) {
            return response()->json(['recorded' => false], 404);
        }

        if ($validated['event'] === 'undo_dislike') {
            UserInteraction::removeDislike(
                auth()->user(),
                $request->session()->getId(),
                $target
            );

            return response()->json(['recorded' => true, 'undone' => true]);
        }

        UserInteraction::record(
            auth()->user(),
            $request->session()->getId(),
            $validated['event'],
            $target
        );

        return response()->json(['recorded' => true]);
    }
}
