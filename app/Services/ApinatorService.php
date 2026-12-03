<?php

namespace App\Services;

use Apinator\Apinator;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApinatorService
{
    public const SYSTEM_CHANNEL = 'edenti-system';

    public const PRESENCE_ONLINE_CHANNEL = 'presence-edenti-online';

    public static function isConfigured(): bool
    {
        return ! empty(config('services.apinator.app_id'))
            && ! empty(config('services.apinator.key'))
            && ! empty(config('services.apinator.secret'));
    }

    public static function isEnabled(): bool
    {
        return self::isConfigured() && PlatformSetting::realtimeEnabled();
    }

    public static function client(): ?Apinator
    {
        if (! self::isConfigured()) {
            return null;
        }

        return new Apinator(
            appId: (string) config('services.apinator.app_id'),
            key: (string) config('services.apinator.key'),
            secret: (string) config('services.apinator.secret'),
            cluster: (string) config('services.apinator.cluster', 'us'),
        );
    }

    /**
     * Publicar un evento en tiempo real si el socket está habilitado.
     *
     * @param  string|array<int, string>  $channels
     * @param  array<string, mixed>  $data
     */
    public static function publish(string|array $channels, string $event, array $data, ?string $socketId = null, bool $force = false): bool
    {
        if (! $force && ! self::isEnabled()) {
            return false;
        }

        $client = self::client();
        if (! $client) {
            return false;
        }

        try {
            $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
            if ($payload === false) {
                return false;
            }

            if (is_array($channels)) {
                $channels = array_values(array_unique(array_filter($channels)));
                if (empty($channels)) {
                    return false;
                }
                $client->trigger($event, $payload, null, $channels, $socketId);
            } else {
                $client->trigger($event, $payload, $channels, null, $socketId);
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Apinator publish failed: '.$e->getMessage(), [
                'event' => $event,
                'channels' => $channels,
            ]);

            return false;
        }
    }

    /**
     * Firmar suscripción a canal privado o de presencia.
     *
     * @param  array<string, mixed>|null  $channelData
     * @return array<string, string>|null
     */
    public static function authenticateChannel(string $socketId, string $channelName, ?array $channelData = null): ?array
    {
        $client = self::client();
        if (! $client) {
            return null;
        }

        $encodedData = $channelData !== null ? json_encode($channelData, JSON_UNESCAPED_UNICODE) : null;

        return $client->authenticateChannel($socketId, $channelName, $encodedData ?: null);
    }

    /**
     * Obtener cantidad de usuarios conectados en el canal de presencia global.
     */
    public static function onlineUsersCount(): int
    {
        if (! self::isEnabled()) {
            return 0;
        }

        $client = self::client();
        if (! $client) {
            return 0;
        }

        try {
            $info = $client->getChannel(self::PRESENCE_ONLINE_CHANNEL);

            return (int) ($info['subscription_count'] ?? 0);
        } catch (Throwable $e) {
            // 404 significa que actualmente hay 0 suscriptores en el canal
            return 0;
        }
    }

    /**
     * Configuración pública segura para inyectar en el cliente JS (nunca incluye el secret).
     *
     * @return array<string, mixed>
     */
    public static function frontendConfig(?int $userId = null): array
    {
        return [
            'enabled' => self::isEnabled(),
            'configured' => self::isConfigured(),
            'key' => self::isConfigured() ? (string) config('services.apinator.key') : '',
            'cluster' => (string) config('services.apinator.cluster', 'us'),
            'authEndpoint' => route('apinator.auth', [], false),
            'systemChannel' => self::SYSTEM_CHANNEL,
            'presenceChannel' => self::PRESENCE_ONLINE_CHANNEL,
            'userChannel' => $userId ? "private-user.{$userId}" : null,
        ];
    }
}
