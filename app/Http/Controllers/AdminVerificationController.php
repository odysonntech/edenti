<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVerificationController extends Controller
{
    private function ensureAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido para administradores.');
        }
    }

    /**
     * Listado de solicitudes de verificación en el panel de administración.
     */
    public function index(Request $request): View
    {
        $this->ensureAdmin();

        $status = $request->query('status', 'all');

        $query = VerificationRequest::with(['user', 'reviewer'])->latest();

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $requests = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => VerificationRequest::count(),
            'pending' => VerificationRequest::where('status', 'pending')->count(),
            'approved' => VerificationRequest::where('status', 'approved')->count(),
            'rejected' => VerificationRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.verifications.index', compact('requests', 'counts', 'status'));
    }

    /**
     * Ver detalles completos de una solicitud.
     */
    public function show(VerificationRequest $verification): View
    {
        $this->ensureAdmin();

        $verification->load(['user', 'reviewer']);

        return view('admin.verifications.show', compact('verification'));
    }

    /**
     * Sirve de forma privada y autorizada el documento oficial adjunto.
     */
    public function document(VerificationRequest $verification): StreamedResponse
    {
        $this->ensureAdmin();

        if (! $verification->document_path) {
            abort(404);
        }

        if (MediaStorage::spacesConfigured() && Storage::disk('spaces')->exists($verification->document_path)) {
            return Storage::disk('spaces')->response($verification->document_path);
        }

        if (Storage::disk('local')->exists($verification->document_path)) {
            return Storage::disk('local')->response($verification->document_path);
        }

        if (Storage::disk('public')->exists($verification->document_path)) {
            return Storage::disk('public')->response($verification->document_path);
        }

        abort(404);
    }

    /**
     * Aprueba la solicitud y otorga la insignia de verificación oficial.
     */
    public function approve(VerificationRequest $verification): RedirectResponse
    {
        $this->ensureAdmin();

        $verification->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'admin_notes' => 'Aprobado oficialmente tras verificar los antecedentes y autenticidad del creador.',
        ]);

        $verification->user->update([
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        SystemNotification::create([
            'user_id' => $verification->user_id,
            'type' => 'verification_approved',
            'title' => '¡Felicidades! Tu cuenta ha sido verificada',
            'message' => 'El equipo de administración de edenti ha verificado tu identidad. Tu insignia oficial ya está visible en tu perfil y publicaciones.',
            'action_url' => $verification->user->profile_url,
            'icon' => 'badge-check',
        ]);

        return back()->with('status', "La cuenta de {$verification->user->name} ha sido verificada con éxito.");
    }

    /**
     * Rechaza la solicitud con motivo fundamentado.
     */
    public function reject(Request $request, VerificationRequest $verification): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ]);

        $verification->update([
            'status' => 'rejected',
            'admin_notes' => $validated['admin_notes'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $verification->user->update([
            'is_verified' => false,
        ]);

        SystemNotification::create([
            'user_id' => $verification->user_id,
            'type' => 'verification_rejected',
            'title' => 'Actualización sobre tu Solicitud de Verificación',
            'message' => 'Tu solicitud de verificación no pudo ser aprobada en este momento. Motivo: '.$validated['admin_notes'],
            'action_url' => $verification->user->profile_url,
        ]);

        return back()->with('status', "La solicitud de {$verification->user->name} ha sido rechazada con las notas correspondientes.");
    }

    /**
     * Revoca manualmente la verificación de un usuario.
     */
    public function revoke(User $user): RedirectResponse
    {
        $this->ensureAdmin();

        $user->update([
            'is_verified' => false,
            'verified_at' => null,
        ]);

        SystemNotification::create([
            'user_id' => $user->id,
            'type' => 'verification_revoked',
            'title' => 'Insignia de Verificación Removida',
            'message' => 'Un administrador ha retirado la insignia de verificación de tu cuenta.',
            'action_url' => $user->profile_url,
        ]);

        return back()->with('status', "Se ha revocado la verificación de {$user->name}.");
    }

    /**
     * Otorga manualmente la verificación a cualquier usuario desde el panel.
     */
    public function grant(User $user): RedirectResponse
    {
        $this->ensureAdmin();

        $user->update([
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        SystemNotification::create([
            'user_id' => $user->id,
            'type' => 'verification_approved',
            'title' => '¡Tu cuenta ha sido verificada!',
            'message' => 'Un administrador te ha otorgado la insignia oficial de verificación de edenti.',
            'action_url' => $user->profile_url,
            'icon' => 'badge-check',
        ]);

        return back()->with('status', "Se ha otorgado la insignia de verificación a {$user->name}.");
    }
}
