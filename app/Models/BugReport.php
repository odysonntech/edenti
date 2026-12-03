<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BugReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reporter_name',
        'reporter_email',
        'title',
        'category',
        'severity',
        'page_url',
        'description',
        'screenshot_path',
        'user_agent',
        'ip_address',
        'status',
        'admin_notes',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['open', 'in_progress']);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'ui' => 'Interfaz / Diseño',
            'payment' => 'Pagos / Billetera / Créditos',
            'download' => 'Descarga de Archivos',
            'auth' => 'Login / Registro / Sesión',
            'marketplace' => 'Marketplace / Catálogo',
            'creator' => 'Estudio de Creador',
            'performance' => 'Rendimiento / Lentitud',
            default => 'Otro Problema',
        };
    }

    public function getSeverityBadgeAttribute(): array
    {
        return match ($this->severity) {
            'critical' => [
                'bg' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot' => 'bg-rose-600',
                'label' => 'CRÍTICA',
            ],
            'high' => [
                'bg' => 'bg-orange-50 text-orange-700 border-orange-200',
                'dot' => 'bg-orange-600',
                'label' => 'ALTA',
            ],
            'medium' => [
                'bg' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-600',
                'label' => 'MEDIA',
            ],
            'low' => [
                'bg' => 'bg-zinc-100 text-zinc-700 border-zinc-200',
                'dot' => 'bg-zinc-500',
                'label' => 'BAJA',
            ],
            default => [
                'bg' => 'bg-zinc-100 text-zinc-700 border-zinc-200',
                'dot' => 'bg-zinc-500',
                'label' => strtoupper($this->severity),
            ],
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'open' => [
                'bg' => 'bg-rose-50 text-rose-700 border-rose-200',
                'label' => 'Abierto / Nuevo',
            ],
            'in_progress' => [
                'bg' => 'bg-amber-50 text-amber-700 border-amber-200',
                'label' => 'En Revisión',
            ],
            'resolved' => [
                'bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'label' => 'Resuelto',
            ],
            'dismissed' => [
                'bg' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
                'label' => 'Descartado / Inválido',
            ],
            default => [
                'bg' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
                'label' => ucfirst($this->status),
            ],
        };
    }
}
