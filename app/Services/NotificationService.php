<?php

namespace App\Services;

use App\Mail\EdentiNotificationMail;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    /**
     * Tipos de notificación que también disparan un correo transaccional automático.
     */
    private const EMAIL_TYPES = [
        'sale',
        'withdrawal_approved',
        'withdrawal_rejected',
        'verification_approved',
        'verification_rejected',
        'comment',
    ];

    /**
     * Enviar notificación a un usuario específico (BD + Apinator tiempo real + Push FCM + Email transaccional)
     */
    public static function send(
        User|int $user,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        string $icon = 'bell',
        ?array $data = null,
        bool $sendEmail = false
    ): SystemNotification {
        $userModel = $user instanceof User ? $user : User::find($user);
        $userId = $userModel ? $userModel->id : (int) $user;

        $notification = SystemNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'icon' => $icon,
            'data' => $data,
        ]);

        if ($userModel && $userModel->email && ($sendEmail || in_array($type, self::EMAIL_TYPES, true))) {
            try {
                Mail::to($userModel->email)->send(new EdentiNotificationMail(
                    notificationTitle: $title,
                    notificationMessage: $message,
                    actionUrl: $actionUrl,
                    recipientName: $userModel->name,
                ));
            } catch (Throwable $e) {
                Log::warning('Transactional notification email failed: '.$e->getMessage(), [
                    'user_id' => $userModel->id,
                    'type' => $type,
                ]);
            }
        }

        return $notification;
    }

    /**
     * Enviar notificación masiva a todos los usuarios de la plataforma
     */
    public static function broadcastAll(
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        string $icon = 'megaphone',
        ?array $data = null
    ): int {
        $now = now();
        $encodedData = $data ? json_encode($data) : null;
        $total = 0;

        User::query()->select('id')->chunkById(500, function ($users) use ($type, $title, $message, $actionUrl, $icon, $encodedData, $now, &$total) {
            $payload = [];

            foreach ($users as $user) {
                $payload[] = [
                    'user_id' => $user->id,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $actionUrl,
                    'icon' => $icon,
                    'data' => $encodedData,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($payload)) {
                SystemNotification::insert($payload);
                $total += count($payload);
            }
        });

        if ($total > 0) {
            ApinatorService::publish(
                ApinatorService::SYSTEM_CHANNEL,
                'notification.broadcast',
                [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $actionUrl,
                    'icon' => $icon,
                    'created_at_human' => 'ahora',
                ]
            );

            FirebasePushService::sendToAll($title, $message, $actionUrl, ['type' => $type]);
        }

        return $total;
    }
}
