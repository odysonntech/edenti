<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Services\ApinatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApinatorController extends Controller
{
    /**
     * Endpoint de autenticación para canales privados y de presencia en Apinator.
     */
    public function auth(Request $request): JsonResponse
    {
        if (! ApinatorService::isEnabled()) {
            return response()->json(['error' => 'Realtime socket is disabled by administrator.'], 403);
        }

        $validated = $request->validate([
            'socket_id' => ['required', 'string', 'max:120'],
            'channel_name' => ['required', 'string', 'max:200'],
        ]);

        $socketId = $validated['socket_id'];
        $channel = $validated['channel_name'];
        $user = auth()->user();

        // Canal privado de notificaciones por usuario
        if (str_starts_with($channel, 'private-user.')) {
            $requestedUserId = (int) substr($channel, strlen('private-user.'));
            if (! $user || $user->id !== $requestedUserId) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            $auth = ApinatorService::authenticateChannel($socketId, $channel);

            return response()->json($auth ?: ['error' => 'Auth failed'], $auth ? 200 : 500);
        }

        // Canal global de presencia para contar usuarios conectados en tiempo real
        if ($channel === ApinatorService::PRESENCE_ONLINE_CHANNEL) {
            if ($user) {
                $channelData = [
                    'user_id' => 'user-'.$user->id,
                    'user_info' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role,
                        'authenticated' => true,
                    ],
                ];
            } else {
                $guestId = $request->session()->get('edenti_guest_socket_id');
                if (! $guestId) {
                    $guestId = 'guest-'.substr(sha1($request->session()->getId().'|'.$request->ip()), 0, 12);
                    $request->session()->put('edenti_guest_socket_id', $guestId);
                }

                $channelData = [
                    'user_id' => $guestId,
                    'user_info' => [
                        'name' => 'Visitante',
                        'role' => 'guest',
                        'authenticated' => false,
                    ],
                ];
            }

            $auth = ApinatorService::authenticateChannel($socketId, $channel, $channelData);

            return response()->json($auth ?: ['error' => 'Auth failed'], $auth ? 200 : 500);
        }

        return response()->json(['error' => 'Unknown channel'], 403);
    }

    /**
     * Conectar o desconectar globalmente el WebSocket Apinator (Solo Admin).
     */
    public function toggleRealtime(Request $request): JsonResponse|RedirectResponse
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido a administradores.');
        }

        $current = PlatformSetting::realtimeEnabled();
        $next = $request->has('enabled') ? $request->boolean('enabled') : ! $current;

        PlatformSetting::setRealtimeEnabled($next, auth()->id());

        if (! $next) {
            // Avisar a todos los clientes conectados para que cierren el WebSocket al instante
            ApinatorService::publish(
                ApinatorService::SYSTEM_CHANNEL,
                'socket.disabled',
                [
                    'enabled' => false,
                    'message' => 'El administrador ha desconectado el servidor de tiempo real.',
                ],
                null,
                true
            );
        }

        $statusText = $next
            ? __('Socket de tiempo real (Apinator) CONECTADO correctamente.')
            : __('Socket de tiempo real (Apinator) DESCONECTADO. Todas las sesiones activas fueron cerradas.');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'enabled' => $next,
                'online_users' => $next ? ApinatorService::onlineUsersCount() : 0,
                'message' => $statusText,
            ]);
        }

        return back()->with('status', $statusText);
    }

    /**
     * Consultar el número de usuarios conectados y estado del socket (Solo Admin).
     */
    public function onlineUsers(): JsonResponse
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403);
        }

        $enabled = PlatformSetting::realtimeEnabled();

        return response()->json([
            'enabled' => $enabled,
            'configured' => ApinatorService::isConfigured(),
            'online_users' => $enabled ? ApinatorService::onlineUsersCount() : 0,
        ]);
    }
}
