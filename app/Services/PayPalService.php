<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPalService
{
    public function isConfigured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    public function baseUrl(): string
    {
        return config('services.paypal.mode', 'sandbox') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public function getAccessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Las credenciales de PayPal no están configuradas en el servidor.');
        }

        $response = Http::asForm()
            ->withBasicAuth(
                (string) config('services.paypal.client_id'),
                (string) config('services.paypal.secret'),
            )
            ->timeout(15)
            ->post($this->baseUrl().'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (! $response->successful() || ! $response->json('access_token')) {
            throw new RuntimeException('No se pudo autenticar con la API de PayPal.');
        }

        return (string) $response->json('access_token');
    }

    /**
     * Verifica una orden capturada directamente contra la API de PayPal.
     *
     * @return array{order_id: string, capture_id: ?string, amount: float, currency: string, status: string, raw: array<string, mixed>}
     */
    public function verifyCompletedOrder(string $orderId): array
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl().'/v2/checkout/orders/'.urlencode($orderId));

        if (! $response->successful()) {
            throw new RuntimeException('La orden de PayPal no existe o no pudo ser verificada.');
        }

        $data = $response->json();
        $status = (string) ($data['status'] ?? '');

        if ($status !== 'COMPLETED') {
            throw new RuntimeException("La orden de PayPal no se encuentra completada (estado actual: {$status}).");
        }

        $expectedCurrency = strtoupper((string) config('services.paypal.currency', 'USD'));
        $purchaseUnit = $data['purchase_units'][0] ?? [];
        $capture = $purchaseUnit['payments']['captures'][0] ?? null;

        if ($capture && ($capture['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('La captura del pago en PayPal no está completada.');
        }

        $amountValue = (float) ($capture['amount']['value'] ?? $purchaseUnit['amount']['value'] ?? 0);
        $currencyCode = strtoupper((string) ($capture['amount']['currency_code'] ?? $purchaseUnit['amount']['currency_code'] ?? ''));

        if ($amountValue <= 0) {
            throw new RuntimeException('El monto reportado por PayPal no es válido.');
        }

        if ($currencyCode !== $expectedCurrency) {
            throw new RuntimeException("La moneda del pago ({$currencyCode}) no coincide con la moneda de la plataforma ({$expectedCurrency}).");
        }

        return [
            'order_id' => (string) ($data['id'] ?? $orderId),
            'capture_id' => isset($capture['id']) ? (string) $capture['id'] : null,
            'amount' => round($amountValue, 2),
            'currency' => $currencyCode,
            'status' => $status,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    /**
     * Verifica criptográficamente la firma de un webhook entrante de PayPal.
     */
    public function verifyWebhookSignature(Request $request): bool
    {
        $webhookId = config('services.paypal.webhook_id');
        if (! $this->isConfigured() || empty($webhookId)) {
            return false;
        }

        $authAlgo = $request->header('PAYPAL-AUTH-ALGO');
        $certUrl = $request->header('PAYPAL-CERT-URL');
        $transmissionId = $request->header('PAYPAL-TRANSMISSION-ID');
        $transmissionSig = $request->header('PAYPAL-TRANSMISSION-SIG');
        $transmissionTime = $request->header('PAYPAL-TRANSMISSION-TIME');

        if (! $authAlgo || ! $certUrl || ! $transmissionId || ! $transmissionSig || ! $transmissionTime) {
            return false;
        }

        $webhookEvent = json_decode($request->getContent(), true);
        if (! is_array($webhookEvent)) {
            return false;
        }

        try {
            $token = $this->getAccessToken();

            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
                    'auth_algo' => $authAlgo,
                    'cert_url' => $certUrl,
                    'transmission_id' => $transmissionId,
                    'transmission_sig' => $transmissionSig,
                    'transmission_time' => $transmissionTime,
                    'webhook_id' => $webhookId,
                    'webhook_event' => $webhookEvent,
                ]);

            return $response->successful() && $response->json('verification_status') === 'SUCCESS';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Envía dinero a una cuenta PayPal mediante la API oficial de PayPal Payouts.
     *
     * @return array{batch_id: string, batch_status: string, raw: array<string, mixed>}
     */
    public function sendPayout(
        string $receiverEmail,
        float $amount,
        string $senderBatchId,
        string $senderItemId,
        ?string $note = null
    ): array {
        if ($amount <= 0) {
            throw new RuntimeException('El monto del payout debe ser mayor a $0.00.');
        }

        $token = $this->getAccessToken();
        $currency = strtoupper((string) config('services.paypal.currency', 'USD'));

        $payload = [
            'sender_batch_header' => [
                'sender_batch_id' => $senderBatchId,
                'email_subject' => 'Has recibido un pago de edenti',
                'email_message' => 'Tu solicitud de retiro de ganancias en edenti fue aprobada y enviada a tu cuenta PayPal.',
            ],
            'items' => [
                [
                    'recipient_type' => 'EMAIL',
                    'amount' => [
                        'value' => number_format($amount, 2, '.', ''),
                        'currency' => $currency,
                    ],
                    'note' => $note ?: "Retiro de ganancias en edenti (#{$senderItemId})",
                    'sender_item_id' => $senderItemId,
                    'receiver' => trim($receiverEmail),
                ],
            ],
        ];

        $response = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->baseUrl().'/v1/payments/payouts', $payload);

        $data = $response->json();

        if (! $response->successful() || empty($data['batch_header']['payout_batch_id'])) {
            $issue = $data['details'][0]['issue'] ?? $data['name'] ?? null;
            $description = $data['details'][0]['description'] ?? $data['message'] ?? 'PayPal rechazó la solicitud de payout.';
            $detail = $issue ? "{$issue}: {$description}" : $description;

            throw new RuntimeException("Error de PayPal Payouts ({$response->status()}): {$detail}");
        }

        return [
            'batch_id' => (string) $data['batch_header']['payout_batch_id'],
            'batch_status' => (string) ($data['batch_header']['batch_status'] ?? 'PENDING'),
            'raw' => is_array($data) ? $data : [],
        ];
    }

    /**
     * Consulta en tiempo real el estado de un lote de PayPal Payouts.
     *
     * @return array{batch_id: string, batch_status: string, item_status: ?string, transaction_id: ?string, raw: array<string, mixed>}
     */
    public function getPayoutBatchStatus(string $payoutBatchId): array
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl().'/v1/payments/payouts/'.urlencode($payoutBatchId));

        $data = $response->json();

        if (! $response->successful() || empty($data['batch_header']['payout_batch_id'])) {
            $message = $data['message'] ?? 'No se pudo consultar el estado del payout en PayPal.';
            throw new RuntimeException("Error al consultar PayPal Payouts ({$response->status()}): {$message}");
        }

        $firstItem = $data['items'][0] ?? [];

        return [
            'batch_id' => (string) $data['batch_header']['payout_batch_id'],
            'batch_status' => (string) ($data['batch_header']['batch_status'] ?? 'PENDING'),
            'item_status' => isset($firstItem['transaction_status']) ? (string) $firstItem['transaction_status'] : null,
            'transaction_id' => isset($firstItem['transaction_id']) ? (string) $firstItem['transaction_id'] : null,
            'raw' => is_array($data) ? $data : [],
        ];
    }
}
