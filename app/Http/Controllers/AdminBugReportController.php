<?php

namespace App\Http\Controllers;

use App\Models\BugReport;
use App\Models\SystemNotification;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminBugReportController extends Controller
{
    /**
     * Listado y filtrado de reportes de errores
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();

        $query = BugReport::with(['user', 'resolver']);

        if ($request->filled('q')) {
            $search = '%'.trim($request->input('q')).'%';
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', $search)
                    ->orWhere('description', 'like', $search)
                    ->orWhere('reporter_name', 'like', $search)
                    ->orWhere('reporter_email', 'like', $search)
                    ->orWhere('page_url', 'like', $search);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $reports = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total' => BugReport::count(),
            'open' => BugReport::where('status', 'open')->count(),
            'in_progress' => BugReport::where('status', 'in_progress')->count(),
            'resolved' => BugReport::where('status', 'resolved')->count(),
            'critical' => BugReport::where('severity', 'critical')->whereIn('status', ['open', 'in_progress'])->count(),
        ];

        return view('admin.bug-reports.index', compact('reports', 'stats'));
    }

    /**
     * Detalle completo del reporte de error
     */
    public function show(BugReport $report)
    {
        $this->ensureAdmin();
        $report->load(['user', 'resolver']);

        return view('admin.bug-reports.show', compact('report'));
    }

    /**
     * Sirve de forma privada la captura de pantalla del reporte
     */
    public function screenshot(BugReport $report)
    {
        $this->ensureAdmin();

        if (! $report->screenshot_path) {
            abort(404);
        }

        if (MediaStorage::spacesConfigured() && Storage::disk('spaces')->exists($report->screenshot_path)) {
            return Storage::disk('spaces')->response($report->screenshot_path);
        }

        if (Storage::disk('local')->exists($report->screenshot_path)) {
            return Storage::disk('local')->response($report->screenshot_path);
        }

        if (Storage::disk('public')->exists($report->screenshot_path)) {
            return Storage::disk('public')->response($report->screenshot_path);
        }

        abort(404);
    }

    /**
     * Actualizar estado y notas de resolución del reporte
     */
    public function update(Request $request, BugReport $report)
    {
        $this->ensureAdmin();

        $request->validate([
            'status' => ['required', 'string', 'in:open,in_progress,resolved,dismissed'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $previousStatus = $report->status;
        $report->status = $request->status;
        $report->admin_notes = $request->admin_notes;

        if ($request->status === 'resolved' && $previousStatus !== 'resolved') {
            $report->resolved_by = auth()->id();
            $report->resolved_at = now();
        } elseif ($request->status !== 'resolved') {
            $report->resolved_by = null;
            $report->resolved_at = null;
        }

        $report->save();

        // Si el reportero es un usuario registrado y el estado cambió a resuelto, notificarle
        if ($report->user_id && $request->status === 'resolved' && $previousStatus !== 'resolved') {
            SystemNotification::create([
                'user_id' => $report->user_id,
                'type' => 'bug_resolved',
                'title' => "Reporte de Error Resuelto: {$report->title}",
                'message' => 'El equipo técnico ha resuelto la incidencia reportada. ¡Gracias por ayudarnos a mejorar edenti!',
                'action_url' => route('home'),
                'icon' => 'check-circle',
                'data' => ['bug_report_id' => $report->id],
            ]);
        }

        return back()->with('status', "Reporte de error #{$report->id} actualizado correctamente a estado '{$report->getStatusBadgeAttribute()['label']}'.");
    }

    /**
     * Eliminar un reporte
     */
    public function destroy(BugReport $report)
    {
        $this->ensureAdmin();

        if ($report->screenshot_path) {
            MediaStorage::deletePrivate($report->screenshot_path);
            MediaStorage::deletePublic($report->screenshot_path);
        }

        $id = $report->id;
        $report->delete();

        return redirect()->route('admin.bug-reports.index')->with('status', "El reporte #{$id} ha sido eliminado.");
    }

    private function ensureAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, 'Acceso restringido para administradores.');
        }
    }
}
