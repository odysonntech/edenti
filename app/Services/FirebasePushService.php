<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebasePushService
{
    public static function isFrontendConfigured(): bool
    {
        return ! empty(config('services.firebase.project_id'))
            && ! empty(config('services.firebase.api_key'))
            && ! empty(config('services.firebase.messaging_sender_id'))
            && ! empty(config('services.firebase.app_id'));
    }

    public static function isBackendConfigured(): bool
    {
        $creds = self::serviceAccountCredentials();

        return $creds !== null
            && ! empty($creds['project_id'])
            && ! empty($creds['client_email'])
            && ! empty($creds['private_key']);
    }

    /**
     * Configuración pública de Firebase Web SDK (nunca expone claves privadas del servidor).
     *
     * @return array<string, mixed>
     */
    public static function frontendConfig(): array
    {
        return [
            'configured' => self::isFrontendConfigured(),
            'backendReady' => self::isBackendConfigured(),
            'apiKey' => (string) config('services.firebase.api_key', ''),
            'authDomain' => (string) config('services.firebase.auth_domain', ''),
            'projectId' => (string) config('services.firebase.project_id', ''),
            'storageBucket' => (string) config('services.firebase.storage_bucket', ''),
            'messagingSenderId' => (string) config('services.firebase.messaging_sender_id', ''),
            'appId' => (string) config('services.firebase.app_id', ''),
            'vapidKey' => (string) config('services.firebase.vapid_key', ''),
        ];
    }

    /**
     * Enviar notificación push FCM v1 a todos los dispositivos registrados de un usuario.
     *
     * @param  array<string, mixed>  $data
     */
    public static function sendToUser(int $userId, string $title, string $body, ?string $actionUrl = null, array $data = []): int
    {
        if (! self::isBackendConfigured()) {
            return 0;
        }

        $tokens = FcmToken::where('user_id', $userId)->pluck('token')->all();
        if (empty($tokens)) {
            return 0;
        }

        return self::sendToTokens($tokens, $title, $body, $actionUrl, $data);
    }

    /**
     * Enviar notificación push masiva a todos los tokens registrados.
     *
     * @param  array<string, mixed>  $data
     */
    public static function sendToAll(string $title, string $body, ?string $actionUrl = null, array $data = []): int
    {
        if (! self::isBackendConfigured()) {
            return 0;
        }

        $sent = 0;
        FcmToken::query()->select('id', 'token')->chunkById(100, function ($chunk) use ($title, $body, $actionUrl, $data, &$sent) {
            $sent += self::sendToTokens($chunk->pluck('token')->all(), $title, $body, $actionUrl, $data);
        });

        return $sent;
    }

    /**
     * @param  array<int, string>  $tokens
     * @param  array<string, mixed>  $data
     */
    public static function sendToTokens(array $tokens, string $title, string $body, ?string $actionUrl = null, array $data = []): int
    {
        if (empty($tokens) || ! self::isBackendConfigured()) {
            return 0;
        }

        $creds = self::serviceAccountCredentials();
        $accessToken = self::getAccessToken($creds);
        if (! $accessToken) {
            return 0;
        }

        $projectId = $creds['project_id'];
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $stringData = self::stringifyData(array_merge($data, [
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl ?: url('/notifications'),
        ]));

        $sent = 0;
        foreach ($tokens as $token) {
            try {
                $response = Http::withToken($accessToken)
                    ->timeout(6)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'webpush' => [
                                'fcm_options' => [
                                    'link' => $actionUrl ?: url('/notifications'),
                                ],
                                'notification' => [
                                    'icon' => asset('favicon.ico'),
                                    'badge' => asset('favicon.ico'),
                                ],
                            ],
                            'data' => $stringData,
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;
                    FcmToken::where('token', $token)->update(['last_used_at' => now()]);
                } elseif (in_array($response->status(), [404, 410], true) || str_contains($response->body(), 'UNREGISTERED')) {
                    // Limpiar tokens expirados o desregistrados
                    FcmToken::where('token', $token)->delete();
                } else {
                    Log::warning('FCM push failed', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('FCM push exception: '.$e->getMessage());
            }
        }

        return $sent;
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string}|null
     */
    private static function serviceAccountCredentials(): ?array
    {
        $path = config('services.firebase.credentials_path');
        if (is_string($path) && $path !== '') {
            $resolved = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)
                ? $path
                : base_path($path);

            if (is_file($resolved) && is_readable($resolved)) {
                $json = json_decode((string) file_get_contents($resolved), true);
                if (is_array($json) && ! empty($json['client_email']) && ! empty($json['private_key'])) {
                    return [
                        'project_id' => (string) ($json['project_id'] ?? config('services.firebase.project_id')),
                        'client_email' => (string) $json['client_email'],
                        'private_key' => (string) $json['private_key'],
                    ];
                }
            }
        }

        $projectId = (string) config('services.firebase.project_id', '');
        $clientEmail = (string) config('services.firebase.client_email', '');
        $privateKey = str_replace('\\n', "\n", (string) config('services.firebase.private_key', ''));

        if ($projectId !== '' && $clientEmail !== '' && $privateKey !== '') {
            return [
                'project_id' => $projectId,
                'client_email' => $clientEmail,
                'private_key' => $privateKey,
            ];
        }

        return null;
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string}  $creds
     */
    private static function getAccessToken(array $creds): ?string
    {
        return Cache::remember('firebase_fcm_access_token_'.md5($creds['client_email']), 3000, function () use ($creds) {
            try {
                $now = time();
                $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
                $claims = self::base64UrlEncode(json_encode([
                    'iss' => $creds['client_email'],
                    'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                    'aud' => 'https://oauth2.googleapis.com/token',
                    'iat' => $now,
                    'exp' => $now + 3600,
                ]));

                $unsigned = $header.'.'.$claims;
                $signature = '';
                $signed = openssl_sign($unsigned, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);

                if (! $signed) {
                    return null;
                }

                $jwt = $unsigned.'.'.self::base64UrlEncode($signature);

                $response = Http::asForm()->timeout(8)->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

                if (! $response->successful()) {
                    Log::warning('Firebase OAuth token request failed', ['body' => $response->body()]);

                    return null;
                }

                return $response->json('access_token');
            } catch (Throwable $e) {
                Log::warning('Firebase OAuth token exception: '.$e->getMessage());

                return null;
            }
        });
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function stringifyData(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if ($v === null) {
                continue;
            }
            $out[(string) $k] = is_scalar($v) ? (string) $v : (json_encode($v) ?: '');
        }

        return $out;
    }
}
