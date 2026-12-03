<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductItem;
use App\Models\SavedItem;
use App\Models\SavedProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveService
{
    /**
     * Cache en memoria por request: [userId => ['products' => [id => true], 'items' => [id => true]]]
     *
     * @var array<int, array{products: array<int, bool>, items: array<int, bool>}>
     */
    protected static array $userSavesCache = [];

    public static function clearCache(): void
    {
        self::$userSavesCache = [];
    }

    /**
     * Carga todos los guardados del usuario en dos consultas ligeras por request.
     *
     * @return array{products: array<int, bool>, items: array<int, bool>}
     */
    protected static function loadUserSaves(int $userId): array
    {
        if (! isset(self::$userSavesCache[$userId])) {
            $products = [];
            foreach (SavedProduct::where('user_id', $userId)->pluck('product_id') as $productId) {
                $products[(int) $productId] = true;
            }

            $items = [];
            foreach (SavedItem::where('user_id', $userId)->pluck('product_item_id') as $itemId) {
                $items[(int) $itemId] = true;
            }

            self::$userSavesCache[$userId] = [
                'products' => $products,
                'items' => $items,
            ];
        }

        return self::$userSavesCache[$userId];
    }

    public static function hasSavedProduct(?User $user, int $productId): bool
    {
        if (! $user) {
            return false;
        }

        $saves = self::loadUserSaves($user->id);

        return isset($saves['products'][$productId]);
    }

    public static function hasSavedItem(?User $user, int $itemId): bool
    {
        if (! $user) {
            return false;
        }

        $saves = self::loadUserSaves($user->id);

        return isset($saves['items'][$itemId]);
    }

    /**
     * Alterna el guardado (bookmark) de una librería.
     *
     * @return array{saved: bool, saves_count: int}
     */
    public static function toggleProduct(User $user, Product $product): array
    {
        $result = DB::transaction(function () use ($user, $product): array {
            $existing = SavedProduct::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->delete();
                $saved = false;
            } else {
                SavedProduct::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                ]);
                $saved = true;
            }

            $count = SavedProduct::where('product_id', $product->id)->count();
            $product->forceFill(['saves_count' => $count])->save();

            return [
                'saved' => $saved,
                'saves_count' => $count,
            ];
        });

        self::clearCache();

        return $result;
    }

    /**
     * Alterna el guardado (bookmark) de un ítem individual.
     *
     * @return array{saved: bool, saves_count: int}
     */
    public static function toggleItem(User $user, ProductItem $item): array
    {
        $result = DB::transaction(function () use ($user, $item): array {
            $existing = SavedItem::where('user_id', $user->id)
                ->where('product_item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->delete();
                $saved = false;
            } else {
                SavedItem::create([
                    'user_id' => $user->id,
                    'product_item_id' => $item->id,
                ]);
                $saved = true;
            }

            $count = SavedItem::where('product_item_id', $item->id)->count();
            $item->forceFill(['saves_count' => $count])->save();

            return [
                'saved' => $saved,
                'saves_count' => $count,
            ];
        });

        self::clearCache();

        return $result;
    }
}
