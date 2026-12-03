<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Support\Collection;

class DiscountService
{
    /** @var Collection<int, Discount>|null */
    protected static ?Collection $cachedActiveDiscounts = null;

    public static function clearCache(): void
    {
        self::$cachedActiveDiscounts = null;
    }

    /**
     * Obtiene todos los descuentos actualmente activos (cacheados en memoria por request).
     *
     * @return Collection<int, Discount>
     */
    protected static function activeDiscounts(): Collection
    {
        if (self::$cachedActiveDiscounts === null) {
            self::$cachedActiveDiscounts = Discount::currentlyActive()
                ->with('user')
                ->get();
        }

        return self::$cachedActiveDiscounts;
    }

    /**
     * Devuelve el mejor descuento automático aplicable a una librería completa.
     *
     * @return array{discount: Discount, amount: float, final_price: float, original_price: float, badge: string, label: string}|null
     */
    public static function bestForProduct(Product $product, ?User $user = null, bool $forUpdate = false): ?array
    {
        $originalPrice = (float) $product->price;
        if ($originalPrice <= 0) {
            return null;
        }

        $candidates = $forUpdate
            ? Discount::currentlyActive()->with('user')->lockForUpdate()->get()
            : self::activeDiscounts();

        $best = null;

        foreach ($candidates as $discount) {
            if (! $discount->appliesToProduct($product, $user)) {
                continue;
            }

            $amount = $discount->calculateDiscount($originalPrice);
            if ($amount <= 0) {
                continue;
            }

            if ($best === null || $amount > $best['amount']) {
                $best = [
                    'discount' => $discount,
                    'amount' => $amount,
                    'original_price' => $originalPrice,
                    'final_price' => max(0.0, round($originalPrice - $amount, 2)),
                    'badge' => $discount->badge_label,
                    'label' => $discount->name,
                ];
            }
        }

        return $best;
    }

    /**
     * Devuelve el mejor descuento automático aplicable a un ítem individual.
     *
     * @return array{discount: Discount, amount: float, final_price: float, original_price: float, badge: string, label: string}|null
     */
    public static function bestForItem(ProductItem $item, ?User $user = null, bool $forUpdate = false): ?array
    {
        $originalPrice = (float) $item->price;
        if ($originalPrice <= 0) {
            return null;
        }

        $candidates = $forUpdate
            ? Discount::currentlyActive()->with('user')->lockForUpdate()->get()
            : self::activeDiscounts();

        if ($candidates->isEmpty()) {
            return null;
        }

        if (! $item->relationLoaded('product')) {
            $item->load('product');
        }

        $best = null;

        foreach ($candidates as $discount) {
            if (! $discount->appliesToItem($item, $user)) {
                continue;
            }

            $amount = $discount->calculateDiscount($originalPrice);
            if ($amount <= 0) {
                continue;
            }

            if ($best === null || $amount > $best['amount']) {
                $best = [
                    'discount' => $discount,
                    'amount' => $amount,
                    'original_price' => $originalPrice,
                    'final_price' => max(0.0, round($originalPrice - $amount, 2)),
                    'badge' => $discount->badge_label,
                    'label' => $discount->name,
                ];
            }
        }

        return $best;
    }
}
