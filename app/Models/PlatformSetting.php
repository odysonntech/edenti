<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PlatformSetting extends Model
{
    public const COMMISSION_PERCENT_KEY = 'commission_percent';

    public const DEFAULT_COMMISSION_PERCENT = 10.0;

    public const MIN_WITHDRAWAL_KEY = 'min_withdrawal_amount';

    public const DEFAULT_MIN_WITHDRAWAL = 20.0;

    public const REALTIME_ENABLED_KEY = 'realtime_enabled';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $cacheKey = 'platform_setting:'.$key;

        return Cache::rememberForever($cacheKey, function () use ($key, $default) {
            if (! Schema::hasTable('platform_settings')) {
                return $default;
            }

            $record = static::query()->find($key);

            return $record ? $record->value : $default;
        });
    }

    public static function setValue(string $key, mixed $value, ?int $userId = null): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value !== null ? (string) $value : null,
                'updated_by' => $userId,
            ]
        );

        Cache::forget('platform_setting:'.$key);
    }

    /**
     * Porcentaje de comisión de la plataforma (ej. 10.0 para 10%).
     */
    public static function commissionPercent(): float
    {
        $raw = static::getValue(self::COMMISSION_PERCENT_KEY, self::DEFAULT_COMMISSION_PERCENT);

        if (! is_numeric($raw)) {
            return self::DEFAULT_COMMISSION_PERCENT;
        }

        return round(max(0.0, min(100.0, (float) $raw)), 2);
    }

    /**
     * Tasa decimal de comisión para cálculos financieros (ej. 0.10 para 10%).
     */
    public static function commissionRate(): float
    {
        return round(static::commissionPercent() / 100, 4);
    }

    /**
     * Porcentaje neto que recibe el creador por cada venta (ej. 90.0 para 90%).
     */
    public static function creatorSharePercent(): float
    {
        return round(max(0.0, 100.0 - static::commissionPercent()), 2);
    }

    /**
     * Porcentaje de comisión formateado sin ceros innecesarios (ej. "10" o "12.5").
     */
    public static function formattedCommissionPercent(): string
    {
        return self::formatPercent(static::commissionPercent());
    }

    /**
     * Porcentaje para creadores formateado sin ceros innecesarios (ej. "90" o "87.5").
     */
    public static function formattedCreatorSharePercent(): string
    {
        return self::formatPercent(static::creatorSharePercent());
    }

    public static function setCommissionPercent(float $percent, ?int $userId = null): float
    {
        $normalized = round(max(0.0, min(100.0, $percent)), 2);

        static::setValue(self::COMMISSION_PERCENT_KEY, self::formatPercent($normalized), $userId);

        return $normalized;
    }

    /**
     * Monto mínimo en USD permitido para solicitar retiros de ganancias.
     */
    public static function minWithdrawalAmount(): float
    {
        $raw = static::getValue(self::MIN_WITHDRAWAL_KEY, self::DEFAULT_MIN_WITHDRAWAL);

        if (! is_numeric($raw)) {
            return self::DEFAULT_MIN_WITHDRAWAL;
        }

        return round(max(0.0, (float) $raw), 2);
    }

    public static function formattedMinWithdrawalAmount(): string
    {
        return number_format(static::minWithdrawalAmount(), 2, '.', '');
    }

    public static function setMinWithdrawalAmount(float $amount, ?int $userId = null): float
    {
        $normalized = round(max(0.0, min(100000.0, $amount)), 2);

        static::setValue(self::MIN_WITHDRAWAL_KEY, number_format($normalized, 2, '.', ''), $userId);

        return $normalized;
    }

    public static function realtimeEnabled(): bool
    {
        $raw = static::getValue(self::REALTIME_ENABLED_KEY, '1');

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setRealtimeEnabled(bool $enabled, ?int $userId = null): bool
    {
        static::setValue(self::REALTIME_ENABLED_KEY, $enabled ? '1' : '0', $userId);

        return $enabled;
    }

    public static function formatPercent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
