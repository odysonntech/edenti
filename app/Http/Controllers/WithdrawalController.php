<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\NotificationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalController extends Controller
{
    /**
     * Panel de retiros de dinero del creador.
     */
    public function index()
    {
        $user = auth()->user();
        $wallet = $user->getWallet();
        $earningsBalance = (float) ($wallet->earnings_balance ?? 0);
        $minWithdrawalAmount = PlatformSetting::minWithdrawalAmount();

        $withdrawals = WithdrawalRequest::where('user_id', $user->id)
            ->with('processor')
            ->latest()
            ->paginate(12);

        $stats = [
            'pending_amount' => (float) WithdrawalRequest::where('user_id', $user->id)
                ->where('status', WithdrawalRequest::STATUS_PENDING)
                ->sum('amount'),
            'pending_count' => WithdrawalRequest::where('user_id', $user->id)
                ->where('status', WithdrawalRequest::STATUS_PENDING)
                ->count(),
            'approved_amount' => (float) WithdrawalRequest::where('user_id', $user->id)
                ->where('status', WithdrawalRequest::STATUS_APPROVED)
                ->sum('amount'),
            'approved_count' => WithdrawalRequest::where('user_id', $user->id)
                ->where('status', WithdrawalRequest::STATUS_APPROVED)
                ->count(),
        ];

        return view('creator.withdrawals', compact(
            'wallet',
            'earningsBalance',
            'minWithdrawalAmount',
            'withdrawals',
            'stats'
        ));
    }

    /**
     * Registrar una nueva solicitud de retiro de dinero reservando el saldo atómicamente.
     */
    public function store(Request $request)
    {
        $minConfigured = PlatformSetting::minWithdrawalAmount();
        $effectiveMin = max(0.01, $minConfigured);
        $formattedMin = number_format($effectiveMin, 2);

        $destinationRules = ['required', 'string', 'max:255'];
        if ($request->input('method') === WithdrawalRequest::METHOD_PAYPAL) {
            $destinationRules[] = 'email';
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.$effectiveMin],
            'method' => ['required', 'in:paypal,bank_transfer'],
            'payout_destination' => $destinationRules,
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Debes indicar el monto que deseas retirar.',
            'amount.numeric' => 'El monto a retirar debe ser un número válido.',
            'amount.min' => "El monto mínimo de retiro configurado es de \${$formattedMin}.",
            'method.required' => 'Selecciona un método de retiro.',
            'method.in' => 'El método de retiro seleccionado no es válido.',
            'payout_destination.required' => 'Debes indicar la cuenta de destino para recibir el pago.',
            'payout_destination.email' => 'Para retiros vía PayPal debes ingresar un correo electrónico válido.',
        ]);

        $amount = round((float) $validated['amount'], 2);
        $user = auth()->user();
        $wallet = $user->getWallet();

        if ((float) ($wallet->earnings_balance ?? 0) < $amount) {
            return back()
                ->withInput()
                ->withErrors(['amount' => "No dispones de suficientes ganancias disponibles (\${$wallet->earnings_balance}) para retirar \${$amount}."]);
        }

        try {
            $withdrawal = DB::transaction(function () use ($user, $wallet, $amount, $validated) {
                $reference = 'WD-'.strtoupper(Str::random(10));

                $wallet->debitEarnings(
                    $amount,
                    'withdrawal',
                    "Solicitud de retiro #{$reference} ({$validated['method']})",
                    $reference,
                    [
                        'action' => 'withdrawal_request',
                        'method' => $validated['method'],
                        'destination' => $validated['payout_destination'],
                    ]
                );

                return WithdrawalRequest::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'amount' => $amount,
                    'method' => $validated['method'],
                    'payout_destination' => trim($validated['payout_destination']),
                    'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
                    'status' => WithdrawalRequest::STATUS_PENDING,
                    'reference_id' => $reference,
                ]);
            });

            NotificationService::send(
                $user,
                'credits',
                'Solicitud de Retiro Registrada',
                "Tu solicitud de retiro #{$withdrawal->reference_id} por \$".number_format($amount, 2).' fue recibida y está pendiente de aprobación.',
                route('creator.withdrawals.index'),
                'banknote'
            );

            // Notificar a los administradores
            User::where('role', 'admin')->get()->each(function (User $admin) use ($user, $withdrawal, $amount): void {
                NotificationService::send(
                    $admin,
                    'system',
                    'Nueva Solicitud de Retiro',
                    "{$user->name} solicitó retirar \$".number_format($amount, 2)." vía {$withdrawal->method_label} (#{$withdrawal->reference_id}).",
                    route('admin.withdrawals.index', ['status' => 'pending']),
                    'banknote'
                );
            });

            return redirect()
                ->route('creator.withdrawals.index')
                ->with('status', "¡Solicitud de retiro #{$withdrawal->reference_id} por \$".number_format($amount, 2).' enviada! El monto fue reservado mientras el equipo la procesa.');
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['amount' => $e->getMessage()]);
        }
    }

    /**
     * Cancelar una solicitud pendiente propia y devolver los fondos a ganancias.
     */
    public function cancel(WithdrawalRequest $withdrawal)
    {
        $user = auth()->user();

        if ($withdrawal->user_id !== $user->id) {
            abort(403, 'No tienes permisos para cancelar esta solicitud.');
        }

        try {
            $refunded = DB::transaction(function () use ($withdrawal, $user) {
                $locked = WithdrawalRequest::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isPending()) {
                    return false;
                }

                $locked->update([
                    'status' => WithdrawalRequest::STATUS_CANCELLED,
                    'processed_at' => now(),
                ]);

                $wallet = $user->getWallet();
                $wallet->creditEarnings(
                    (float) $locked->amount,
                    'withdrawal_refund',
                    "Reembolso por cancelación de retiro #{$locked->reference_id}",
                    $locked->reference_id.'-CANCEL',
                    ['withdrawal_id' => $locked->id, 'reason' => 'cancelled_by_creator']
                );

                return true;
            });

            if (! $refunded) {
                return back()->withErrors(['error' => 'Esta solicitud ya fue procesada y no puede cancelarse.']);
            }

            return back()->with('status', "Solicitud #{$withdrawal->reference_id} cancelada. Los fondos (\$".number_format((float) $withdrawal->amount, 2).') volvieron a tu saldo de ganancias.');
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
