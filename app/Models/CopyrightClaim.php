<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CopyrightClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'product_item_id',
        'claimant_name',
        'claimant_email',
        'claimant_type',
        'claimant_company',
        'original_work_title',
        'original_work_url',
        'infringement_type',
        'description',
        'evidence_file_path',
        'signature',
        'good_faith_confirmed',
        'status',
        'admin_notes',
        'resolution_action',
        'resolved_by',
        'resolved_at',
        'counter_claim_text',
        'counter_claim_submitted_at',
        'counter_claim_evidence_path',
    ];

    protected function casts(): array
    {
        return [
            'good_faith_confirmed' => 'boolean',
            'resolved_at' => 'datetime',
            'counter_claim_submitted_at' => 'datetime',
        ];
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

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'pending' => ['bg' => 'bg-amber-100 text-amber-800 border-amber-300', 'label' => 'Pendiente'],
            'under_review' => ['bg' => 'bg-blue-100 text-blue-800 border-blue-300', 'label' => 'En Revisión'],
            'upheld' => ['bg' => 'bg-red-100 text-red-800 border-red-300', 'label' => 'Aceptada (Infracción Confirmada)'],
            'rejected' => ['bg' => 'bg-zinc-100 text-zinc-700 border-zinc-300', 'label' => 'Desestimada / Rechazada'],
            'counter_claimed' => ['bg' => 'bg-purple-100 text-purple-800 border-purple-300', 'label' => 'Contra-notificada (Disputa)'],
            default => ['bg' => 'bg-zinc-100 text-zinc-700 border-zinc-200', 'label' => ucfirst($this->status)],
        };
    }
}
