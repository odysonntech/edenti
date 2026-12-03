<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\PayPalService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayPalWebhookController extends Controller
{
    public function __construct(private readonly PayPalService $payPalService) {}

    /**
     * Webhook de PayPal para acreditar pagos verificados criptográficamente
     */
    public function handle(Request $request)
    {
        if (! $this->payPalService->verifyWebhookSignature($request)) {
            Log::warning('PayPal Webhook rechazado por firma inválida o no configurada.');

            return response()->json(['error' => 'Invalid webhook signature.'], 403);
        }

        $payload = $request->all();
        $eventType = $payload['event_type'] ?? null;

        Log::info("PayPal Webhook verificado recibido: {$eventType}", ['event' => $eventType]);

        // Procesar únicamente capturas completadas (evita acreditar órdenes solo aprobadas o doble crédito)
        if ($eventType === 'PAYMENT.CAPTURE.COMPLETED') {
            $resource = $payload['resource'] ?? [];
            $captureId = $resource['id'] ?? null;
            $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? $captureId;
            $amount = round((float) ($resource['amount']['value'] ?? 0), 2);
            $currency = strtoupper((string) ($resource['amount']['currency_code'] ?? ''));
            $expectedCurrency = strtoupper((string) config('services.paypal.currency', 'USD'));
            $customId = $resource['custom_id'] ?? null;

            if ($orderId && $amount > 0 && $customId && $currency === $expectedCurrency) {
                try {
                    DB::transaction(function () use ($orderId, $captureId, $amount, $currency, $customId, $resource) {
                        $existing = WalletTransaction::where('reference_id', $orderId)
                            ->lockForUpdate()
                            ->first();

                        if ($existing) {
                            return;
                        }

                        $wallet = Wallet::where('user_id', $customId)->first();
                        if (! $wallet) {
                            return;
                        }

                        $wallet->credit(
                            $amount,
                            'deposit',
                            "Acreditación Webhook PayPal #{$orderId}",
                            (string) $orderId,
                            [
                                'webhook' => true,
                                'order_id' => $orderId,
                                'capture_id' => $captureId,
                                'currency' => $currency,
                                'payload' => $resource,
                            ]
                        );

                        Log::info("Saldo acreditado exitosamente vía Webhook a usuario #{$customId}");
                    });
                } catch (Exception $e) {
                    Log::error('Error al acreditar saldo por webhook: '.$e->getMessage());
                }
            }
        }

        return response()->json(['status' => 'success'], 200);
    }
}
