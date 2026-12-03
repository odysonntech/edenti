<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\MediaStorage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'password',
        'avatar',
        'cover_photo',
        'headline',
        'bio',
        'location',
        'website',
        'instagram_handle',
        'twitter_handle',
        'is_verified',
        'verified_at',
        'is_blocked',
        'blocked_reason',
        'blocked_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (User $user) {
            $user->wallet()->create(['balance' => 0.00, 'earnings_balance' => 0.00]);
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isVerified(): bool
    {
        return (bool) $this->is_verified;
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function getWallet(): Wallet
    {
        return $this->wallet ?? $this->wallet()->create(['balance' => 0.00, 'earnings_balance' => 0.00]);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'buyer_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Purchase::class, 'seller_id');
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function savedProducts(): HasMany
    {
        return $this->hasMany(SavedProduct::class)->latest();
    }

    public function savedItems(): HasMany
    {
        return $this->hasMany(SavedItem::class)->latest();
    }

    public function hasSavedProduct(int $productId): bool
    {
        return \App\Services\SaveService::hasSavedProduct($this, $productId);
    }

    public function hasSavedItem(int $itemId): bool
    {
        return \App\Services\SaveService::hasSavedItem($this, $itemId);
    }

    public function productComments(): HasMany
    {
        return $this->hasMany(ProductComment::class)->latest();
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(FcmToken::class);
    }

    public function systemNotifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->systemNotifications()->unread()->count();
    }

    // Sistema de Seguidores (Follows)
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function isFollowing(User $user): bool
    {
        return $this->following()->where('following_id', $user->id)->exists();
    }

    public function isFollowedBy(User $user): bool
    {
        return $this->followers()->where('follower_id', $user->id)->exists();
    }

    public function follow(User $user): void
    {
        if ($this->id !== $user->id && ! $this->isFollowing($user)) {
            $this->following()->attach($user->id);
        }
    }

    public function unfollow(User $user): void
    {
        $this->following()->detach($user->id);
    }

    // Solicitudes de Verificación
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function latestVerificationRequest(): HasOne
    {
        return $this->hasOne(VerificationRequest::class)->latestOfMany();
    }

    public function hasPurchased(int $productId): bool
    {
        return $this->purchases()
            ->where('product_id', $productId)
            ->whereNull('product_item_id')
            ->exists();
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class)->latest();
    }

    public function isBlocked(): bool
    {
        return (bool) $this->is_blocked;
    }

    public function block(?string $reason = null): void
    {
        $this->update([
            'is_blocked' => true,
            'blocked_reason' => $reason,
            'blocked_at' => now(),
        ]);
    }

    public function unblock(): void
    {
        $this->update([
            'is_blocked' => false,
            'blocked_reason' => null,
            'blocked_at' => null,
        ]);
    }

    public function hasPurchasedItem(int $itemId): bool
    {
        $item = ProductItem::find($itemId);
        if (! $item) {
            return false;
        }

        if ($this->hasPurchased($item->product_id)) {
            return true;
        }

        return $this->purchases()->where('product_item_id', $itemId)->exists();
    }

    public function getProfileUrlAttribute(): string
    {
        return route('user.profile', $this->username ?: $this->id);
    }

    public function getAvatarUrlAttribute(): string
    {
        $url = MediaStorage::publicUrl($this->avatar);

        return $url ?: 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=8be836&color=111&bold=true';
    }

    public function getCoverUrlAttribute(): ?string
    {
        return MediaStorage::publicUrl($this->cover_photo);
    }
}
