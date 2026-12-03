<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Throwable;

class UserInteraction extends Model
{
    public $timestamps = false;

    public const EVENT_VIEW = 'view';

    public const EVENT_PREVIEW = 'preview';

    public const EVENT_LIKE = 'like';

    public const EVENT_SAVE = 'save';

    public const EVENT_COMMENT = 'comment';

    public const EVENT_FOLLOW = 'follow';

    public const EVENT_PURCHASE = 'purchase';

    public const EVENT_DISLIKE = 'dislike';

    public const WEIGHTS = [
        self::EVENT_VIEW => 1.5,
        self::EVENT_PREVIEW => 2.2,
        self::EVENT_LIKE => 4.0,
        self::EVENT_SAVE => 5.0,
        self::EVENT_COMMENT => 5.5,
        self::EVENT_FOLLOW => 6.0,
        self::EVENT_PURCHASE => 9.0,
        self::EVENT_DISLIKE => -7.0,
    ];

    protected $fillable = [
        'user_id',
        'session_id',
        'interactable_type',
        'interactable_id',
        'event',
        'weight',
        'category_id',
        'subcategory_id',
        'creator_id',
        'type_label',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Registra una señal de comportamiento para alimentar el motor de recomendaciones.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function record(
        ?User $user,
        ?string $sessionId,
        string $event,
        Product|ProductItem|User $target,
        array $meta = []
    ): void {
        if (! $user && ! $sessionId) {
            return;
        }

        try {
            if (! Schema::hasTable('user_interactions')) {
                return;
            }

            $type = $target->getMorphClass();
            $id = (int) $target->getKey();

            // Evitar duplicados recientes de vistas, previews o dislikes
            if (in_array($event, [self::EVENT_VIEW, self::EVENT_PREVIEW, self::EVENT_DISLIKE], true)) {
                $window = $event === self::EVENT_DISLIKE ? now()->subDays(30) : now()->subMinutes(5);
                $recentExists = static::query()
                    ->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->where('session_id', $sessionId))
                    ->where('interactable_type', $type)
                    ->where('interactable_id', $id)
                    ->where('event', $event)
                    ->where('created_at', '>=', $window)
                    ->exists();

                if ($recentExists) {
                    return;
                }
            }

            $categoryId = null;
            $subcategoryId = null;
            $creatorId = null;
            $typeLabel = null;

            if ($target instanceof Product) {
                $categoryId = $target->category_id;
                $subcategoryId = $target->subcategory_id;
                $creatorId = $target->user_id;
                $typeLabel = $target->type_label;
            } elseif ($target instanceof ProductItem) {
                $product = $target->relationLoaded('product') ? $target->product : $target->product()->first();
                $categoryId = $product?->category_id;
                $subcategoryId = $product?->subcategory_id;
                $creatorId = $product?->user_id;
                $typeLabel = $target->type_label ?: $product?->type_label;
            } elseif ($target instanceof User) {
                $creatorId = $target->id;
            }

            static::create([
                'user_id' => $user?->id,
                'session_id' => $user ? null : $sessionId,
                'interactable_type' => $type,
                'interactable_id' => $id,
                'event' => $event,
                'weight' => self::WEIGHTS[$event] ?? 1.0,
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'creator_id' => $creatorId,
                'type_label' => $typeLabel ? mb_substr($typeLabel, 0, 60) : null,
                'meta' => ! empty($meta) ? $meta : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Nunca interrumpir flujos de usuario si falla el tracking
        }
    }

    /**
     * Deshace una señal negativa («No me interesa») registrada por el usuario.
     */
    public static function removeDislike(
        ?User $user,
        ?string $sessionId,
        Product|ProductItem|User $target
    ): void {
        if (! $user && ! $sessionId) {
            return;
        }

        try {
            if (! Schema::hasTable('user_interactions')) {
                return;
            }

            static::query()
                ->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->where('session_id', $sessionId))
                ->where('interactable_type', $target->getMorphClass())
                ->where('interactable_id', (int) $target->getKey())
                ->where('event', self::EVENT_DISLIKE)
                ->delete();
        } catch (Throwable) {
        }
    }
}
