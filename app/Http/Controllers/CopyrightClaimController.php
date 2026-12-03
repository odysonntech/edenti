<?php

namespace App\Http\Controllers;

use App\Models\CopyrightClaim;
use App\Models\Product;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CopyrightClaimController extends Controller
{
    /**
     * Enviar reclamación de derechos de autor (Público / Creadores)
     * Basado en estándares DMCA / YouTube / Beatstars / Spotify
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'product_item_id' => ['nullable', 'exists:product_items,id'],
            'claimant_name' => ['required', 'string', 'max:150'],
            'claimant_email' => ['required', 'email', 'max:150'],
            'claimant_type' => ['required', 'string', 'in:owner,author,exclusive_licensee,legal_representative'],
            'claimant_company' => ['nullable', 'string', 'max:150'],
            'original_work_title' => ['required', 'string', 'max:255'],
            'original_work_url' => ['required', 'url', 'max:500'],
            'infringement_type' => ['required', 'string', 'in:unauthorized_sample,audio_theft,artwork_theft,full_copy,trademark,other'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'signature' => ['required', 'string', 'max:150'],
            'good_faith_confirmed' => ['accepted'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,png,jpeg,zip', 'max:20480'],
        ]);

        $evidencePath = null;
        if ($request->hasFile('evidence_file')) {
            $evidencePath = $request->file('evidence_file')->store('claims/evidence', 'local');
        }

        $claim = CopyrightClaim::create([
            'user_id' => auth()->id(),
            'product_id' => $request->product_id,
            'product_item_id' => $request->product_item_id,
            'claimant_name' => $request->claimant_name,
            'claimant_email' => $request->claimant_email,
            'claimant_type' => $request->claimant_type,
            'claimant_company' => $request->claimant_company,
            'original_work_title' => $request->original_work_title,
            'original_work_url' => $request->original_work_url,
            'infringement_type' => $request->infringement_type,
            'description' => $request->description,
            'evidence_file_path' => $evidencePath,
            'signature' => $request->signature,
            'good_faith_confirmed' => true,
            'status' => 'pending',
        ]);

        // Notificar al dueño del producto sobre la reclamación recibida
        $product = Product::find($request->product_id);
        if ($product && $product->user) {
            NotificationService::send(
                $product->user,
                'claim',
                'Reclamación de Derechos Recibida',
                "Se ha presentado una reclamación de derechos sobre '{$product->title}'. Puedes revisar los detalles y apelar en tu Panel de Creador.",
                route('creator.claims'),
                'scale',
                ['claim_id' => $claim->id]
            );
        }

        return back()->with('status', 'Tu reclamación de derechos ha sido registrada exitosamente. El equipo de moderación investigará el caso conforme a la ley y las políticas de la plataforma.');
    }

    /**
     * Panel Admin: Listado de Reclamaciones
     */
    public function adminIndex(Request $request)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $status = $request->query('status');
        $query = CopyrightClaim::with(['product.user', 'productItem', 'user', 'resolver'])->latest();

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $claims = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => CopyrightClaim::count(),
            'pending' => CopyrightClaim::where('status', 'pending')->count(),
            'counter_claimed' => CopyrightClaim::where('status', 'counter_claimed')->count(),
            'under_review' => CopyrightClaim::where('status', 'under_review')->count(),
            'upheld' => CopyrightClaim::where('status', 'upheld')->count(),
            'rejected' => CopyrightClaim::where('status', 'rejected')->count(),
        ];

        return view('admin.copyright.index', compact('claims', 'counts', 'status'));
    }

    /**
     * Panel Admin: Ver detalle de una reclamación
     */
    public function adminShow(CopyrightClaim $claim)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $claim->load(['product.user', 'productItem', 'user', 'resolver']);

        return view('admin.copyright.show', compact('claim'));
    }

    /**
     * Panel Admin: Resolver reclamación o apelación
     */
    public function adminResolve(Request $request, CopyrightClaim $claim)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'action' => ['required', 'in:uphold_and_block,under_review,reject,restore,accept_appeal,reject_appeal'],
            'admin_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $admin = auth()->user();

        return DB::transaction(function () use ($request, $claim, $admin) {
            $action = $request->action;
            $notes = $request->admin_notes;

            if ($action === 'uphold_and_block') {
                // Reclamación aceptada: Infracción confirmada -> Bloquear contenido
                $reason = "Bloqueado por infracción de derechos de autor (Reclamación #{$claim->id} - Obra: {$claim->original_work_title})";

                if ($claim->product_item_id) {
                    $item = $claim->productItem;
                    if ($item) {
                        $item->update([
                            'status' => 'blocked',
                            'moderation_reason' => $reason,
                        ]);
                    }
                    $resolutionAction = 'blocked_item';
                } else {
                    $claim->product->update([
                        'status' => 'blocked',
                        'moderation_reason' => $reason,
                        'moderated_by' => $admin->id,
                    ]);
                    $resolutionAction = 'blocked_library';
                }

                $claim->update([
                    'status' => 'upheld',
                    'resolution_action' => $resolutionAction,
                    'admin_notes' => $notes,
                    'resolved_by' => $admin->id,
                    'resolved_at' => now(),
                ]);

                if ($claim->product && $claim->product->user) {
                    NotificationService::send(
                        $claim->product->user,
                        'claim',
                        'Contenido Bloqueado por Moderación',
                        "El recurso '{$claim->product->title}' ha sido bloqueado tras una reclamación de derechos. Puedes apelar desde tu Panel de Creador.",
                        route('creator.claims'),
                        'ban'
                    );
                }

                $msg = 'Reclamación aceptada con éxito: El contenido ha sido bloqueado.';
            } elseif ($action === 'accept_appeal') {
                // Apelación aceptada -> Restaurar contenido
                if ($claim->product_item_id && $claim->productItem) {
                    $claim->productItem->update([
                        'status' => 'published',
                        'moderation_reason' => null,
                    ]);
                } else {
                    $claim->product->update([
                        'status' => 'published',
                        'moderation_reason' => null,
                        'moderated_by' => null,
                    ]);
                }

                $claim->update([
                    'status' => 'rejected',
                    'resolution_action' => 'appeal_accepted_restored',
                    'admin_notes' => $notes.' [Apelación aceptada y contenido restaurado]',
                    'resolved_by' => $admin->id,
                    'resolved_at' => now(),
                ]);

                if ($claim->product && $claim->product->user) {
                    NotificationService::send(
                        $claim->product->user,
                        'appeal',
                        'Apelación Aprobada',
                        "Tu apelación sobre la reclamación #{$claim->id} fue aceptada por moderación. Tu contenido vuelve a estar publicado.",
                        route('creator.claims'),
                        'check-circle'
                    );
                }

                $msg = 'Apelación aprobada con éxito: El contenido ha sido restaurado.';
            } elseif ($action === 'reject_appeal') {
                // Apelación rechazada -> Mantener bloqueo
                $claim->update([
                    'status' => 'upheld',
                    'resolution_action' => 'appeal_rejected',
                    'admin_notes' => $notes.' [Apelación rechazada por moderación]',
                    'resolved_by' => $admin->id,
                    'resolved_at' => now(),
                ]);

                if ($claim->product && $claim->product->user) {
                    NotificationService::send(
                        $claim->product->user,
                        'appeal',
                        'Apelación Rechazada',
                        "Tu apelación sobre la reclamación #{$claim->id} fue rechazada por el equipo de moderación. El bloqueo permanece vigente.",
                        route('creator.claims'),
                        'x-circle'
                    );
                }

                $msg = 'Apelación rechazada: Se mantiene el bloqueo del recurso.';
            } elseif ($action === 'under_review') {
                $claim->update([
                    'status' => 'under_review',
                    'admin_notes' => $notes,
                ]);
                $msg = 'Reclamación puesta en estado de revisión.';
            } elseif ($action === 'reject') {
                $claim->update([
                    'status' => 'rejected',
                    'resolution_action' => 'rejected',
                    'admin_notes' => $notes,
                    'resolved_by' => $admin->id,
                    'resolved_at' => now(),
                ]);
                $msg = 'Reclamación desestimada / rechazada.';
            } elseif ($action === 'restore') {
                if ($claim->product_item_id && $claim->productItem) {
                    $claim->productItem->update([
                        'status' => 'published',
                        'moderation_reason' => null,
                    ]);
                } else {
                    $claim->product->update([
                        'status' => 'published',
                        'moderation_reason' => null,
                        'moderated_by' => null,
                    ]);
                }

                $claim->update([
                    'status' => 'rejected',
                    'resolution_action' => 'restored',
                    'admin_notes' => $notes.' [Contenido restaurado]',
                    'resolved_by' => $admin->id,
                    'resolved_at' => now(),
                ]);
                $msg = 'Contenido restaurado a estado publicado.';
            }

            return redirect()->route('admin.copyright.index')->with('status', $msg);
        });
    }

    /**
     * Vendedor: Enviar contra-notificación / Disputa a una reclamación
     */
    public function submitCounterClaim(Request $request, CopyrightClaim $claim)
    {
        $user = auth()->user();
        if ($claim->product->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'counter_claim_text' => ['required', 'string', 'min:30', 'max:3000'],
        ]);

        $claim->update([
            'status' => 'counter_claimed',
            'counter_claim_text' => $request->counter_claim_text,
            'counter_claim_submitted_at' => now(),
        ]);

        return back()->with('status', 'Tu contra-notificación ha sido enviada al equipo legal y de moderación.');
    }

    /**
     * Descarga autorizada de evidencia privada (reclamación o apelación)
     */
    public function evidence(CopyrightClaim $claim, string $type)
    {
        $user = auth()->user();
        $isOwner = $claim->product && $claim->product->user_id === $user->id;
        $isClaimant = $claim->user_id !== null && $claim->user_id === $user->id;

        if (! $user->isAdmin() && ! $isOwner && ! $isClaimant) {
            abort(403, 'No tienes permiso para acceder a esta evidencia.');
        }

        $path = $type === 'appeal' ? $claim->counter_claim_evidence_path : $claim->evidence_file_path;
        if (! $path) {
            abort(404);
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        abort(404);
    }
}
