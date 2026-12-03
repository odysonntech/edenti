<?php

namespace App\Models;

use App\Services\DiscountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'value',
        'min_spend',
        'max_discount',
        'usage_limit',
        'usage_limit_per_user',
        'times_used',
        'product_id',
        'applies_to',
        'product_item_id',
        'category_id',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_spend' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'usage_limit_per_user' => 'integer',
            'times_used' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => DiscountService::clearCache());
        static::deleted(fn () => DiscountService::clearCache());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(DiscountUsage::class);
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
            })
            ->where(function (Builder $q) {
                $q->whereNull('usage_limit')->orWhereColumn('times_used', '<', 'usage_limit');
            });
    }

    /**
     * Evalúa el estado actual del descuento.
     */
    public function getStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'scheduled';
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'expired';
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return 'exhausted';
        }

        return 'active';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'active' => 'Activo',
            'scheduled' => 'Programado',
            'expired' => 'Vencido',
            'exhausted' => 'Agotado',
            'inactive' => 'Pausado',
            default => 'Desconocido',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'active' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'scheduled' => 'bg-blue-100 text-blue-800 border-blue-200',
            'expired' => 'bg-red-100 text-red-800 border-red-200',
            'exhausted' => 'bg-amber-100 text-amber-800 border-amber-200',
            'inactive' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
            default => 'bg-zinc-100 text-zinc-600 border-zinc-200',
        };
    }

    public function getBadgeLabelAttribute(): string
    {
        if ($this->type === 'percentage') {
            $pct = rtrim(rtrim(number_format((float) $this->value, 2, '.', ''), '0'), '.');

            return "-{$pct}%";
        }

        return '-$'.number_format((float) $this->value, 2);
    }

    /**
     * Calcula el monto de descuento para un precio dado.
     */
    public function calculateDiscount(float $price): float
    {
        if ($price <= 0) {
            return 0.00;
        }

        if ($this->type === 'percentage') {
            $discount = round(($price * (float) $this->value) / 100, 2);
            if ($this->max_discount !== null && $discount > (float) $this->max_discount) {
                $discount = (float) $this->max_discount;
            }
        } else {
            $discount = (float) $this->value;
        }

        return round(min($discount, $price), 2);
    }

    /**
     * Verifica si el descuento está vigente y disponible para un usuario.
     */
    protected function isEligibleForUser(?User $user = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return false;
        }

        if ($user && $this->usage_limit_per_user !== null) {
            $userUsages = $this->usages()->where('user_id', $user->id)->count();
            if ($userUsages >= $this->usage_limit_per_user) {
                return false;
            }
        }

        return true;
    }

    /**
     * Evalúa si el descuento aplica automáticamente a una librería completa.
     */
    public function appliesToProduct(Product $product, ?User $user = null): bool
    {
        if (! $this->isEligibleForUser($user)) {
            return false;
        }

        if ($this->applies_to === 'items_only' || $this->product_item_id !== null) {
            return false;
        }

        if ($this->min_spend !== null && (float) $product->price < (float) $this->min_spend) {
            return false;
        }

        if ($this->product_id !== null && (int) $this->product_id !== (int) $product->id) {
            return false;
        }

        if ($this->category_id !== null && (int) $this->category_id !== (int) $product->category_id) {
            return false;
        }

        $creator = $this->user;
        if ($creator && ! $creator->isAdmin() && (int) $product->user_id !== (int) $creator->id) {
            return false;
        }

        return $this->calculateDiscount((float) $product->price) > 0;
    }

    /**
     * Evalúa si el descuento aplica automáticamente a un ítem individual.
     */
    public function appliesToItem(ProductItem $item, ?User $user = null): bool
    {
        if (! $this->isEligibleForUser($user)) {
            return false;
        }

        if ($this->applies_to === 'library_only') {
            return false;
        }

        if ($this->product_item_id !== null && (int) $this->product_item_id !== (int) $item->id) {
            return false;
        }

        if ($this->product_id !== null && (int) $this->product_id !== (int) $item->product_id) {
            return false;
        }

        $product = $item->product;
        if (! $product) {
            return false;
        }

        if ($this->category_id !== null && (int) $this->category_id !== (int) $product->category_id) {
            return false;
        }

        $creator = $this->user;
        if ($creator && ! $creator->isAdmin() && (int) $product->user_id !== (int) $creator->id) {
            return false;
        }

        $itemPrice = (float) $item->price;
        if ($this->min_spend !== null && $itemPrice < (float) $this->min_spend) {
            return false;
        }

        return $this->calculateDiscount($itemPrice) > 0;
    }

    public function getTargetLabelAttribute(): string
    {
        if ($this->productItem) {
            return "Ítem: {$this->productItem->title} ({$this->product?->title})";
        }

        if ($this->product) {
            $scope = match ($this->applies_to) {
                'library_only' => ' (Solo pack)',
                'items_only' => ' (Solo ítems)',
                default => '',
            };

            return "{$this->product->title}{$scope}";
        }

        if ($this->category) {
            $scope = match ($this->applies_to) {
                'library_only' => ' (Solo packs)',
                'items_only' => ' (Solo ítems)',
                default => '',
            };

            return "Cat: {$this->category->name}{$scope}";
        }

        return match ($this->applies_to) {
            'library_only' => 'Global (Solo packs)',
            'items_only' => 'Global (Solo ítems)',
            default => 'Global (Packs e Ítems)',
        };
    }
}
