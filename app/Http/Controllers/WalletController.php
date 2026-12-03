<?php

namespace App\Http\Controllers;

use App\Models\WalletTransaction;
use App\Services\NotificationService;
use App\Services\PayPalService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function __construct(private readonly PayPalService $payPalService) {}

    /**
     * Muestra la billetera virtual del usuario y sus transacciones
     */
    public function index()
    {
        $user = auth()->user();
        $wallet = $user->getWallet();
        $transactions = $wallet->transactions()->paginate(15);

        return view('wallet.index', compact('wallet', 'transactions'));
    }

    /**
     * Recarga simulada exclusiva para desarrollo local y pruebas automatizadas
     */
    public function simulateDeposit(Request $request)
    {
        if (! app()->environment(['local', 'testing'])) {
            abort(403, 'Las recargas simuladas solo están disponibles en entorno local o de pruebas.');
        }

        $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:5000'],
        ]);

        $amount = round((float) $request->input('amount'), 2);
        $user = auth()->user();
        $wallet = $user->getWallet();

        try {
            $wallet->credit(
                $amount,
                'deposit',
                "Recarga de créditos (+{$amount}$)",
                'SIM-'.strtoupper(Str::random(10)),
                ['provider' => 'manual_simulation']
            );

            NotificationService::send(
                $user,
                'credits',
                'Créditos Recargados',
                "Se han añadido \${$amount} créditos a tu cuenta de edenti.",
                route('wallet.index'),
                'credit-card'
            );

            return back()->with('status', "¡Has recargado exitosamente \${$amount} créditos a tu cuenta!");
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Endpoint para verificar server-side y acreditar una orden capturada de PayPal
     */
    public function paypalCapture(Request $request)
    {
        $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
        ]);

        $orderId = trim((string) $request->input('order_id'));
        $user = auth()->user();
        $wallet = $user->getWallet();

        try {
            // Verificar la orden directamente contra la API de PayPal (nunca confiar en el monto enviado por el cliente)
            $verified = $this->payPalService->verifyCompletedOrder($orderId);
            $verifiedOrderId = $verified['order_id'];
            $verifiedAmount = $verified['amount'];

            $alreadyCredited = false;

            DB::transaction(function () use ($wallet, $verifiedOrderId, $verifiedAmount, $verified, &$alreadyCredited) {
                $existing = WalletTransaction::where('reference_id', $verifiedOrderId)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $alreadyCredited = true;

                    return;
                }

                $wallet->credit(
                    $verifiedAmount,
                    'deposit',
                    "Depósito PayPal Order #{$verifiedOrderId}",
                    $verifiedOrderId,
                    [
                        'provider' => 'paypal',
                        'order_id' => $verifiedOrderId,
                        'capture_id' => $verified['capture_id'],
                        'currency' => $verified['currency'],
                    ]
                );
            });

            if ($alreadyCredited) {
                return response()->json([
                    'success' => true,
                    'message' => 'Esta orden ya fue acreditada previamente.',
                    'balance' => $wallet->fresh()->balance,
                ]);
            }

            NotificationService::send(
                $user,
                'credits',
                'Créditos Recargados vía PayPal',
                "Se han acreditado \${$verifiedAmount} créditos a tu cuenta exitosamente.",
                route('wallet.index'),
                'credit-card'
            );

            return response()->json([
                'success' => true,
                'message' => "Se han acreditado \${$verifiedAmount} correctamente.",
                'balance' => $wallet->fresh()->balance,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar el pago con PayPal: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * Recargar créditos usando las ganancias acumuladas por ventas
     */
    public function convertEarnings(Request $request)
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:0.50'],
        ]);

        $amount = round((float) $request->amount, 2);
        $user = auth()->user();
        $wallet = $user->getWallet();

        if ((float) $wallet->earnings_balance < $amount) {
            return back()->withErrors([
                'amount' => "No dispones de suficientes ganancias para transferir. Tu saldo de ganancias actual es: \${$wallet->earnings_balance}.",
            ]);
        }

        try {
            $wallet->transferEarningsToCredits($amount);

            NotificationService::send(
                $user,
                'credits',
                'Créditos Recargados desde Ganancias',
                "Has recargado exitosamente \${$amount} créditos usando tus ganancias por ventas de creador.",
                route('wallet.index'),
                'refresh-cw'
            );

            return back()->with('status', "¡Has transferido \${$amount} de tus ganancias a tus créditos de compra exitosamente!");
        } catch (Exception $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }
    }
}
