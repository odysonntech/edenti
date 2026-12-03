<?php

namespace App\Http\Controllers;

use App\Models\FcmToken;
use App\Services\FirebasePushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PushNotificationController extends Controller
{
    /**
     * Registrar o actualizar el token FCM de un navegador para el usuario autenticado.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = auth()->user();

        $record = FcmToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $user->id,
                'device_name' => $validated['device_name'] ?: substr((string) $request->userAgent(), 0, 110),
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'id' => $record->id,
            'message' => __('Notificaciones push activadas en este dispositivo.'),
        ]);
    }

    /**
     * Desactivar/eliminar token FCM del dispositivo actual.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
        ]);

        FcmToken::where('user_id', auth()->id())
            ->where('token', $validated['token'])
            ->delete();

        return response()->json([
            'success' => true,
            'message' => __('Notificaciones push desactivadas en este dispositivo.'),
        ]);
    }

    /**
     * Servir el Service Worker de Firebase Cloud Messaging dinámicamente con la configuración de .env.
     */
    public function serviceWorker(): Response
    {
        $config = FirebasePushService::frontendConfig();

        $firebaseConfigJson = json_encode([
            'apiKey' => $config['apiKey'],
            'authDomain' => $config['authDomain'],
            'projectId' => $config['projectId'],
            'storageBucket' => $config['storageBucket'],
            'messagingSenderId' => $config['messagingSenderId'],
            'appId' => $config['appId'],
        ], JSON_UNESCAPED_SLASHES);

        $js = <<<JS
importScripts('https://www.gstatic.com/firebasejs/11.0.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/11.0.2/firebase-messaging-compat.js');

const edentiFirebaseConfig = {$firebaseConfigJson};

if (edentiFirebaseConfig.apiKey && edentiFirebaseConfig.projectId && edentiFirebaseConfig.messagingSenderId && edentiFirebaseConfig.appId) {
    firebase.initializeApp(edentiFirebaseConfig);
    const messaging = firebase.messaging();

    messaging.onBackgroundMessage((payload) => {
        const title = payload.notification?.title || payload.data?.title || 'edenti';
        const options = {
            body: payload.notification?.body || payload.data?.body || '',
            icon: '/favicon.ico',
            badge: '/favicon.ico',
            data: {
                url: payload.fcmOptions?.link || payload.data?.action_url || '/notifications',
            },
        };
        self.registration.showNotification(title, options);
    });
}

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = event.notification?.data?.url || '/notifications';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if ('focus' in client) {
                    client.navigate(targetUrl);
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
