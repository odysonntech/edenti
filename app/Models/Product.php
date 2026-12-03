<?php

namespace App\Models;

use App\Services\DiscountService;
use App\Services\LikeService;
use App\Services\SaveService;
use App\Support\MediaPreview;
use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'subcategory_id',
        'title',
        'slug',
        'description',
        'price',
        'items_count',
        'type_label',
        'cover_image_path',
        'preview_file_path',
        'download_file_path',
        'disk',
        'file_size_bytes',
        'status',
        'moderation_reason',
        'moderated_by',
        'sales_count',
        'likes_count',
        'saves_count',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'items_count' => 'integer',
            'sales_count' => 'integer',
            'likes_count' => 'integer',
            'saves_count' => 'integer',
            'file_size_bytes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductItem::class)->orderBy('order');
    }

    public function publishedItems(): HasMany
    {
        return $this->hasMany(ProductItem::class)->where('status', 'published')->orderBy('order');
    }

    public function copyrightClaims(): HasMany
    {
        return $this->hasMany(CopyrightClaim::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function savedBy(): HasMany
    {
        return $this->hasMany(SavedProduct::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProductComment::class)->latest();
    }

    public function isLikedBy(?User $user): bool
    {
        return LikeService::hasLikedProduct($user, $this->id);
    }

    public function isSavedBy(?User $user): bool
    {
        return SaveService::hasSavedProduct($user, $this->id);
    }

    public function getAverageRatingAttribute(): ?float
    {
        $avg = $this->comments()->whereNotNull('rating')->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function getActiveDiscount(?User $user = null): ?array
    {
        return DiscountService::bestForProduct($this, $user);
    }

    public function getFinalPrice(?User $user = null): float
    {
        $active = $this->getActiveDiscount($user);
        $afterPromo = $active ? (float) $active['final_price'] : (float) $this->price;

        $bundle = $this->getCompleteThePackCredit($user);
        if ($bundle['eligible'] && $bundle['credit_amount'] > 0) {
            return max(0.0, round($afterPromo - $bundle['credit_amount'], 2));
        }

        return $afterPromo;
    }

    /**
     * Calcula el crédito dinámico «Completa el Pack» basado en lo que el usuario
     * ya pagó por ítems individuales de esta librería.
     *
     * @return array{eligible: bool, items_owned: int, credit_amount: float}
     */
    public function getCompleteThePackCredit(?User $user = null): array
    {
        if (! $user || $user->id === $this->user_id || $user->hasPurchased($this->id)) {
            return [
                'eligible' => false,
                'items_owned' => 0,
                'credit_amount' => 0.0,
            ];
        }

        $itemPurchases = Purchase::where('buyer_id', $user->id)
            ->where('product_id', $this->id)
            ->whereNotNull('product_item_id')
            ->get(['product_item_id', 'price_paid']);

        $itemsOwned = $itemPurchases->count();
        $paidTotal = round((float) $itemPurchases->sum('price_paid'), 2);

        if ($itemsOwned === 0 || $paidTotal <= 0) {
            return [
                'eligible' => false,
                'items_owned' => $itemsOwned,
                'credit_amount' => 0.0,
            ];
        }

        return [
            'eligible' => true,
            'items_owned' => $itemsOwned,
            'credit_amount' => $paidTotal,
        ];
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }

    public function isHidden(): bool
    {
        return $this->status === 'hidden';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function getCoverUrlAttribute(): string
    {
        $url = MediaStorage::publicUrl($this->cover_image_path);

        return $url ?: 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=600&auto=format&fit=crop&q=80';
    }

    public function getPreviewUrlAttribute(): ?string
    {
        return MediaStorage::publicUrl($this->preview_file_path);
    }

    public function getPreviewTypeAttribute(): ?string
    {
        return MediaPreview::detectType($this->preview_file_path);
    }

    /**
     * Tipo efectivo para preview rápido en tarjetas (usa preview_file_path si existe,
     * o la portada como vista previa de imagen en recursos visuales).
     */
    public function getQuickPreviewTypeAttribute(): ?string
    {
        if ($this->preview_type) {
            return $this->preview_type;
        }

        $categorySlug = strtolower((string) ($this->category?->slug ?? ''));
        $typeLabel = strtolower((string) ($this->type_label ?? ''));

        if ($categorySlug === 'image' || str_contains($typeLabel, 'image') || str_contains($typeLabel, 'cover') || str_contains($typeLabel, 'plantilla') || str_contains($typeLabel, 'mockup')) {
            return 'image';
        }

        return null;
    }

    public function getQuickPreviewUrlAttribute(): ?string
    {
        if ($this->preview_type && $this->preview_url) {
            return $this->preview_url;
        }

        if ($this->quick_preview_type === 'image') {
            return $this->cover_url;
        }

        return null;
    }
}
