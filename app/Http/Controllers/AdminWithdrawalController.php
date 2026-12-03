<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\WithdrawalRequest;
use App\Services\NotificationService;
use App\Services\PayPalService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminWithdrawalController extends Controller
{
    public function __construct(private readonly PayPalService $payPalService) {}

    private function ensureAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido a administradores.');
        }
    }

    /**
     * Listado de solicitudes de retiro y configuración de monto mínimo.
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();

        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = WithdrawalRequest::with(['user', 'processor'])->latest();

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_id', 'like', "%{$search}%")
                    ->orWhere('payout_batch_id', 'like', "%{$search}%")
                    ->orWhere('payout_destination', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        $withdrawals = $query->paginate(15)->withQueryString();

        $stats = [
            'pending_count' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_PENDING)->count(),
            'pending_amount' => (float) WithdrawalRequest::where('status', WithdrawalRequest::STATUS_PENDING)->sum('amount'),
            'approved_count' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_APPROVED)->count(),
            'approved_amount' => (float) WithdrawalRequest::where('status', WithdrawalRequest::STATUS_APPROVED)->sum('amount'),
            'rejected_count' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_REJECTED)->count(),
        ];

        $minWithdrawalAmount = PlatformSetting::minWithdrawalAmount();
        $paypalConfigured = $this->payPalService->isConfigured();
        $paypalMode = (string) config('services.paypal.mode', 'sandbox');

        return view('admin.withdrawals.index', compact(
            'withdrawals',
            'stats',
            'status',
            'search',
            'minWithdrawalAmount',
            'paypalConfigured',
            'paypalMode'
        ));
    }

    /**
     * Actualizar el monto mínimo de retiro configurado por el administrador.
     */
    public function updateMinimum(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'min_withdrawal_amount' => ['required', 'numeric', 'min:0', 'max:100000'],
        ], [
            'min_withdrawal_amount.required' => 'Debes indicar el monto mínimo de retiro.',
            'min_withdrawal_amount.numeric' => 'El monto mínimo de retiro debe ser un número válido.',
            'min_withdrawal_amount.min' => 'El monto mínimo de retiro no puede ser negativo.',
            'min_withdrawal_amount.max' => 'El monto mínimo de retiro no puede superar $100,000.',
        ]);

        $saved = PlatformSetting::setMinWithdrawalAmount((float) $validated['min_withdrawal_amount'], auth()->id());

        return back()->with('status', 'Monto mínimo de retiro actualizado a $'.number_format($saved, 2).' USD.');
    }

    /**
     * Aprobar una solicitud de retiro.
     * Si el método es PayPal y payout_mode = paypal_api (por defecto), ejecuta el envío automático por PayPal Payouts API.
     */
    public function approve(Request $request, WithdrawalRequest $withdrawal)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
            'payout_mode' => ['nullable', 'in:paypal_api,manual'],
        ]);

        $adminNotes = isset($validated['admin_notes']) ? trim((string) $validated['admin_notes']) : null;
        $usePayPalApi = $withdrawal->isPayPal() && ($validated['payout_mode'] ?? 'paypal_api') === 'paypal_api';

        if ($usePayPalApi) {
            if (! $this->payPalService->isConfigured()) {
                return back()->withErrors(['error' => 'Las credenciales de PayPal no están configuradas en el servidor. Configúralas o usa aprobación manual.']);
            }

            // Bloqueo atómico antes de llamar a PayPal para evitar pagos duplicados por doble clic
            $lockedForProcessing = DB::transaction(function () use ($withdrawal) {
                $locked = WithdrawalRequest::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isPending() || filled($locked->payout_batch_id)) {
                    return null;
                }

                $locked->update(['status' => WithdrawalRequest::STATUS_PROCESSING]);

                return $locked;
            });

            if (! $lockedForProcessing) {
                return back()->withErrors(['error' => 'Esta solicitud ya está siendo procesada o fue procesada anteriormente.']);
            }

            try {
                $payout = $this->payPalService->sendPayout(
                    receiverEmail: $lockedForProcessing->payout_destination,
                    amount: (float) $lockedForProcessing->amount,
                    senderBatchId: $lockedForProcessing->reference_id,
                    senderItemId: $lockedForProcessing->reference_id,
                    note: $adminNotes ?: "Retiro de ganancias en edenti (#{$lockedForProcessing->reference_id})"
                );

                $lockedForProcessing->update([
                    'status' => WithdrawalRequest::STATUS_APPROVED,
                    'payout_batch_id' => $payout['batch_id'],
                    'payout_status' => $payout['batch_status'],
                    'payout_response' => $payout['raw'],
                    'admin_notes' => $adminNotes ?: "Enviado automáticamente vía PayPal Payouts (Batch: {$payout['batch_id']})",
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                ]);

                if ($lockedForProcessing->user) {
                    NotificationService::send(
                        $lockedForProcessing->user,
                        'credits',
                        '¡Pago Enviado a tu PayPal!',
                        "Tu retiro #{$lockedForProcessing->reference_id} por \$".number_format((float) $lockedForProcessing->amount, 2)." fue enviado automáticamente a {$lockedForProcessing->payout_destination} (PayPal Batch: {$payout['batch_id']}).",
                        route('creator.withdrawals.index'),
                        'check-circle-2'
                    );
                }

                return back()->with('status', "¡Pago enviado por PayPal Payouts! Solicitud #{$lockedForProcessing->reference_id} aprobada (Batch ID: {$payout['batch_id']} • Estado: {$payout['batch_status']}).");
            } catch (Throwable $e) {
                // Revertir estado a pendiente para que el admin pueda reintentar o aprobar manualmente
                WithdrawalRequest::where('id', $lockedForProcessing->id)
                    ->where('status', WithdrawalRequest::STATUS_PROCESSING)
                    ->update(['status' => WithdrawalRequest::STATUS_PENDING]);

                return back()->withErrors(['error' => 'No se pudo completar el envío automático por PayPal: '.$e->getMessage()]);
            }
        }

        // Flujo manual (Transferencia bancaria o confirmación manual)
        try {
            $processed = DB::transaction(function () use ($withdrawal, $adminNotes) {
                $locked = WithdrawalRequest::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isPending()) {
                    return false;
                }

                $locked->update([
                    'status' => WithdrawalRequest::STATUS_APPROVED,
                    'admin_notes' => $adminNotes,
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                ]);

                return true;
            });

            if (! $processed) {
                return back()->withErrors(['error' => 'Esta solicitud ya fue procesada anteriormente.']);
            }

            if ($withdrawal->user) {
                $noteSuffix = $adminNotes ? " Nota: {$adminNotes}" : '';
                NotificationService::send(
                    $withdrawal->user,
                    'credits',
                    '¡Retiro Aprobado y Enviado!',
                    "Tu retiro #{$withdrawal->reference_id} por \$".number_format((float) $withdrawal->amount, 2)." vía {$withdrawal->method_label} fue aprobado y procesado.{$noteSuffix}",
                    route('creator.withdrawals.index'),
                    'check-circle-2'
                );
            }

            return back()->with('status', "Retiro #{$withdrawal->reference_id} marcado como pagado/aprobado.");
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Sincronizar en vivo el estado de un envío de PayPal Payouts.
     */
    public function syncPayoutStatus(WithdrawalRequest $withdrawal)
    {
        $this->ensureAdmin();

        if (! $withdrawal->payout_batch_id) {
            return back()->withErrors(['error' => 'Esta solicitud no tiene un PayPal Batch ID asociado.']);
        }

        try {
            $result = $this->payPalService->getPayoutBatchStatus($withdrawal->payout_batch_id);

            $withdrawal->update([
                'payout_status' => $result['item_status'] ?: $result['batch_status'],
                'payout_response' => $result['raw'],
            ]);

            $statusLabel = $result['item_status'] ?: $result['batch_status'];
            $txSuffix = $result['transaction_id'] ? " • TX: {$result['transaction_id']}" : '';

            return back()->with('status', "Estado de PayPal actualizado para #{$withdrawal->reference_id}: {$statusLabel}{$txSuffix}.");
        } catch (Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Rechazar una solicitud de retiro y reembolsar automáticamente las ganancias al creador.
     */
    public function reject(Request $request, WithdrawalRequest $withdrawal)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ], [
            'admin_notes.required' => 'Indica el motivo del rechazo para notificar al creador.',
        ]);

        try {
            $processed = DB::transaction(function () use ($withdrawal, $validated) {
                $locked = WithdrawalRequest::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isPending()) {
                    return false;
                }

                $locked->update([
                    'status' => WithdrawalRequest::STATUS_REJECTED,
                    'admin_notes' => trim((string) $validated['admin_notes']),
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                ]);

                if ($locked->user) {
                    $wallet = $locked->user->getWallet();
                    $wallet->creditEarnings(
                        (float) $locked->amount,
                        'withdrawal_refund',
                        "Reembolso por retiro rechazado #{$locked->reference_id}",
                        $locked->reference_id.'-REJ',
                        ['withdrawal_id' => $locked->id, 'reason' => trim((string) $validated['admin_notes'])]
                    );
                }

                return true;
            });

            if (! $processed) {
                return back()->withErrors(['error' => 'Esta solicitud ya fue procesada anteriormente.']);
            }

            if ($withdrawal->user) {
                NotificationService::send(
                    $withdrawal->user,
                    'system',
                    'Solicitud de Retiro Rechazada',
                    "Tu solicitud #{$withdrawal->reference_id} por \$".number_format((float) $withdrawal->amount, 2)." fue rechazada y los fondos se devolvieron a tus ganancias. Motivo: {$validated['admin_notes']}",
                    route('creator.withdrawals.index'),
                    'alert-circle'
                );
            }

            return back()->with('status', "Retiro #{$withdrawal->reference_id} rechazado y fondos (\$".number_format((float) $withdrawal->amount, 2).') reembolsados al creador.');
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
