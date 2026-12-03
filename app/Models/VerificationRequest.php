<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_name',
        'category',
        'document_path',
        'website_or_social_links',
        'reason',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'content_creator' => 'Creador de Contenido',
            'music_producer' => 'Productor / Artista Musical',
            'designer' => 'Diseñador / Artista Visual / 3D',
            'company_brand' => 'Empresa / Sello / Marca Registrada',
            'developer' => 'Desarrollador / Programador',
            'education' => 'Educador / Academia',
            default => 'Otro',
        };
    }
}
