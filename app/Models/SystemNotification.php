<?php

namespace App\Models;

use App\Services\ApinatorService;
use App\Services\FirebasePushService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'action_url',
        'icon',
        'read_at',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (SystemNotification $notification) {
            ApinatorService::publish(
                "private-user.{$notification->user_id}",
                'notification.created',
                [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'action_url' => $notification->action_url,
                    'icon' => $notification->lucide_icon,
                    'created_at_human' => $notification->created_at?->diffForHumans() ?? 'ahora',
                ]
            );

            FirebasePushService::sendToUser(
                $notification->user_id,
                $notification->title,
                $notification->message,
                $notification->action_url,
                [
                    'notification_id' => $notification->id,
                    'type' => $notification->type,
                ]
            );
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if (! $this->isRead()) {
            $this->update(['read_at' => now()]);
        }
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->latest();
    }

    /**
     * Devuelve un nombre de icono Lucide válido (mapea también emojis legados en BD).
     */
    public function getLucideIconAttribute(): string
    {
        $icon = trim((string) ($this->icon ?? ''));

        if ($icon !== '' && preg_match('/^[a-z0-9-]+$/', $icon)) {
            return $icon;
        }

        return match ($this->type) {
            'sale' => 'coins',
            'credits' => 'wallet',
            'claim', 'appeal' => 'scale',
            'news' => 'newspaper',
            'bug_report' => 'bug',
            'bug_resolved' => 'check-circle',
            'new_follower' => 'user-plus',
            'verification_approved' => 'badge-check',
            'verification_rejected', 'verification_revoked' => 'shield-alert',
            'verification_request' => 'shield-check',
            'comment' => 'message-square',
            'like' => 'heart',
            'save' => 'bookmark',
            'withdrawal', 'withdrawal_approved', 'withdrawal_rejected' => 'banknote',
            default => 'bell',
        };
    }
}
