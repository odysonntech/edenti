<?php

namespace App\Http\Controllers;

use App\Models\BugReport;
use App\Models\SystemNotification;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\Request;

class BugReportController extends Controller
{
    /**
     * Enviar un reporte de error desde la plataforma
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'in:ui,payment,download,auth,marketplace,creator,performance,other'],
            'severity' => ['required', 'string', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'max:5000'],
            'page_url' => ['nullable', 'string', 'max:500'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'], // 5MB
            'reporter_name' => ['nullable', 'string', 'max:150'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
        ]);

        $user = auth()->user();
        $screenshotPath = null;

        if ($request->hasFile('screenshot')) {
            $stored = MediaStorage::storePrivate($request->file('screenshot'), 'bug-reports');
            $screenshotPath = $stored['path'];
        }

        $report = BugReport::create([
            'user_id' => $user ? $user->id : null,
            'reporter_name' => $user ? $user->name : ($request->reporter_name ?: 'Visitante Anónimo'),
            'reporter_email' => $user ? $user->email : $request->reporter_email,
            'title' => $request->title,
            'category' => $request->category,
            'severity' => $request->severity,
            'page_url' => $request->page_url ?: url()->previous(),
            'description' => $request->description,
            'screenshot_path' => $screenshotPath,
            'user_agent' => $request->userAgent(),
            'ip_address' => $request->ip(),
            'status' => 'open',
        ]);

        // Notificar a todos los administradores en el sistema de notificaciones dinámicas
        $admins = User::where('role', 'admin')->get();
        $severityLabel = strtoupper($report->severity);
        $reporterLabel = $user ? $user->name : ($report->reporter_name ?: 'Visitante');

        foreach ($admins as $admin) {
            SystemNotification::create([
                'user_id' => $admin->id,
                'type' => 'bug_report',
                'title' => "Error [{$severityLabel}]: {$report->title}",
                'message' => "Reportado por {$reporterLabel} en {$report->getCategoryLabelAttribute()}.",
                'action_url' => route('admin.bug-reports.show', $report),
                'icon' => 'bug',
                'data' => [
                    'bug_report_id' => $report->id,
                    'severity' => $report->severity,
                    'category' => $report->category,
                ],
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Reporte #{$report->id} enviado exitosamente. Los administradores han sido notificados.",
                'report_id' => $report->id,
            ]);
        }

        return back()->with('status', "¡Gracias! Tu reporte de error (#{$report->id}) ha sido enviado a los administradores para su pronta resolución.");
    }
}
