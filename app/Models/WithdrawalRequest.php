<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithdrawalRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const METHOD_PAYPAL = 'paypal';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    protected $fillable = [
        'user_id',
        'wallet_id',
        'amount',
        'method',
        'payout_destination',
        'notes',
        'status',
        'reference_id',
        'payout_batch_id',
        'payout_status',
        'payout_response',
        'admin_notes',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payout_response' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isPayPal(): bool
    {
        return $this->method === self::METHOD_PAYPAL;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->method) {
            self::METHOD_PAYPAL => 'PayPal',
            self::METHOD_BANK_TRANSFER => __('Transferencia Bancaria'),
            default => ucfirst(str_replace('_', ' ', (string) $this->method)),
        };
    }

    /**
     * @return array{label: string, classes: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_APPROVED => [
                'label' => __('Pagado / Aprobado'),
                'classes' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            ],
            self::STATUS_REJECTED => [
                'label' => __('Rechazado'),
                'classes' => 'bg-red-100 text-red-700 border-red-200',
            ],
            self::STATUS_CANCELLED => [
                'label' => __('Cancelado'),
                'classes' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
            ],
            self::STATUS_PROCESSING => [
                'label' => __('Procesando'),
                'classes' => 'bg-sky-100 text-sky-800 border-sky-200',
            ],
            default => [
                'label' => __('Pendiente'),
                'classes' => 'bg-amber-100 text-amber-800 border-amber-200',
            ],
        };
    }
}
