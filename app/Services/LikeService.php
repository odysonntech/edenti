<?php

namespace App\Services;

use App\Models\Like;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LikeService
{
    /**
     * Cache en memoria por request: [userId => ['products' => [id => true], 'items' => [id => true]]]
     *
     * @var array<int, array{products: array<int, bool>, items: array<int, bool>}>
     */
    protected static array $userLikesCache = [];

    public static function clearCache(): void
    {
        self::$userLikesCache = [];
    }

    /**
     * Carga todos los likes del usuario en una sola consulta SQL por request.
     *
     * @return array{products: array<int, bool>, items: array<int, bool>}
     */
    protected static function loadUserLikes(int $userId): array
    {
        if (! isset(self::$userLikesCache[$userId])) {
            $rows = Like::where('user_id', $userId)
                ->select(['likeable_type', 'likeable_id'])
                ->get();

            $products = [];
            $items = [];

            foreach ($rows as $row) {
                if ($row->likeable_type === Product::class) {
                    $products[(int) $row->likeable_id] = true;
                } elseif ($row->likeable_type === ProductItem::class) {
                    $items[(int) $row->likeable_id] = true;
                }
            }

            self::$userLikesCache[$userId] = [
                'products' => $products,
                'items' => $items,
            ];
        }

        return self::$userLikesCache[$userId];
    }

    public static function hasLikedProduct(?User $user, int $productId): bool
    {
        if (! $user) {
            return false;
        }

        $likes = self::loadUserLikes($user->id);

        return isset($likes['products'][$productId]);
    }

    public static function hasLikedItem(?User $user, int $itemId): bool
    {
        if (! $user) {
            return false;
        }

        $likes = self::loadUserLikes($user->id);

        return isset($likes['items'][$itemId]);
    }

    /**
     * Alterna el "Me gusta" de un usuario sobre una librería o un ítem individual.
     *
     * @return array{liked: bool, likes_count: int}
     */
    public static function toggle(User $user, Product|ProductItem $likeable): array
    {
        $result = DB::transaction(function () use ($user, $likeable): array {
            $type = $likeable->getMorphClass();

            $existing = Like::where('user_id', $user->id)
                ->where('likeable_type', $type)
                ->where('likeable_id', $likeable->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->delete();
                $liked = false;
            } else {
                Like::create([
                    'user_id' => $user->id,
                    'likeable_type' => $type,
                    'likeable_id' => $likeable->id,
                ]);
                $liked = true;
            }

            $count = Like::where('likeable_type', $type)
                ->where('likeable_id', $likeable->id)
                ->count();

            $likeable->forceFill(['likes_count' => $count])->save();

            return [
                'liked' => $liked,
                'likes_count' => $count,
            ];
        });

        self::clearCache();

        return $result;
    }
}
