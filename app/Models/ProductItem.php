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
use Illuminate\Support\Facades\Storage;

class ProductItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'title',
        'type_label',
        'description',
        'price',
        'file_path',
        'file_name',
        'file_size_bytes',
        'disk',
        'preview_file_path',
        'duration_seconds',
        'order',
        'status',
        'moderation_reason',
        'downloads_count',
        'likes_count',
        'saves_count',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'file_size_bytes' => 'integer',
            'duration_seconds' => 'integer',
            'order' => 'integer',
            'downloads_count' => 'integer',
            'likes_count' => 'integer',
            'saves_count' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function copyrightClaims(): HasMany
    {
        return $this->hasMany(CopyrightClaim::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function isLikedBy(?User $user): bool
    {
        return LikeService::hasLikedItem($user, $this->id);
    }

    public function savedBy(): HasMany
    {
        return $this->hasMany(SavedItem::class, 'product_item_id');
    }

    public function isSavedBy(?User $user): bool
    {
        return SaveService::hasSavedItem($user, $this->id);
    }

    public function getActiveDiscount(?User $user = null): ?array
    {
        return DiscountService::bestForItem($this, $user);
    }

    public function getFinalPrice(?User $user = null): float
    {
        $active = $this->getActiveDiscount($user);

        return $active ? $active['final_price'] : (float) $this->price;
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

    public function getPreviewUrlAttribute(): ?string
    {
        return MediaStorage::publicUrl($this->preview_file_path);
    }

    public function getPreviewTypeAttribute(): ?string
    {
        return MediaPreview::detectType($this->preview_file_path);
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if ($this->disk === 'spaces' && config('filesystems.disks.spaces.key')) {
            return Storage::disk('spaces')->temporaryUrl(
                $this->file_path,
                now()->addMinutes(120),
                [
                    'ResponseContentDisposition' => 'attachment; filename="'.($this->file_name ?? basename($this->file_path)).'"',
                ]
            );
        }

        return Storage::disk('local')->url($this->file_path);
    }

    public function getFormattedSizeAttribute(): string
    {
        if (! $this->file_size_bytes) {
            return 'N/A';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($this->file_size_bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, 1).' '.$units[$pow];
    }
}
