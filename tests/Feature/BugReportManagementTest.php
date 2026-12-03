<?php

namespace Tests\Feature;

use App\Models\BugReport;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugReportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_bug_report(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->post(route('bug-reports.store'), [
            'title' => 'Problema con la barra de navegación',
            'category' => 'ui',
            'severity' => 'medium',
            'description' => 'La barra no se colapsa en pantallas pequeñas.',
            'page_url' => 'http://localhost/catalog',
            'reporter_name' => 'Juan Visitante',
            'reporter_email' => 'juan@example.com',
        ]);

        $response->assertSessionHas('status');

        $report = BugReport::where('title', 'Problema con la barra de navegación')->first();
        $this->assertNotNull($report);
        $this->assertEquals('Juan Visitante', $report->reporter_name);
        $this->assertEquals('juan@example.com', $report->reporter_email);
        $this->assertNull($report->user_id);
        $this->assertEquals('open', $report->status);

        // Se verifica que el administrador recibió una notificación del sistema
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $admin->id,
            'type' => 'bug_report',
        ]);
    }

    public function test_authenticated_user_can_submit_bug_report_with_screenshot(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'name' => 'Ana Creadora']);

        $screenshot = UploadedFile::fake()->create('error_screenshot.png', 500, 'image/png');

        $response = $this->actingAs($user)->post(route('bug-reports.store'), [
            'title' => 'Error al subir ítem de audio',
            'category' => 'creator',
            'severity' => 'high',
            'description' => 'Al arrastrar un archivo .wav de 20MB, el progreso se queda en 0%.',
            'page_url' => 'http://localhost/creator/libraries/1',
            'screenshot' => $screenshot,
        ]);

        $response->assertSessionHas('status');

        $report = BugReport::where('title', 'Error al subir ítem de audio')->first();
        $this->assertNotNull($report);
        $this->assertEquals($user->id, $report->user_id);
        $this->assertEquals('Ana Creadora', $report->reporter_name);
        $this->assertEquals('high', $report->severity);
        $this->assertNotNull($report->screenshot_path);

        Storage::disk('local')->assertExists($report->screenshot_path);

        // Verificar notificación dinámica para el admin
        $notification = SystemNotification::where('user_id', $admin->id)->where('type', 'bug_report')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Error [HIGH]', $notification->title);
    }

    public function test_non_admin_cannot_access_admin_bug_reports(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $report = BugReport::create([
            'title' => 'Error test',
            'category' => 'other',
            'severity' => 'low',
            'description' => 'Test description',
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->get(route('admin.bug-reports.index'));
        $response->assertStatus(403);

        $response = $this->actingAs($user)->get(route('admin.bug-reports.show', $report));
        $response->assertStatus(403);
    }

    public function test_admin_can_view_bug_reports_list_and_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        BugReport::create([
            'title' => 'Fallo crítico en pasarela de pago',
            'category' => 'payment',
            'severity' => 'critical',
            'description' => 'El saldo no se descuenta.',
            'status' => 'open',
        ]);

        BugReport::create([
            'title' => 'Texto desalineado en footer',
            'category' => 'ui',
            'severity' => 'low',
            'description' => 'Detalle cosmético.',
            'status' => 'resolved',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.bug-reports.index'));
        $response->assertStatus(200);
        $response->assertSee('Fallo crítico en pasarela de pago');
        $response->assertSee('Texto desalineado en footer');

        // Filtrar por status 'open'
        $openResponse = $this->actingAs($admin)->get(route('admin.bug-reports.index', ['status' => 'open']));
        $openResponse->assertStatus(200);
        $openResponse->assertSee('Fallo crítico en pasarela de pago');
        $openResponse->assertDontSee('Texto desalineado en footer');
    }

    public function test_admin_can_update_status_and_resolution_notes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Developer']);
        $user = User::factory()->create(['role' => 'user']);

        $report = BugReport::create([
            'user_id' => $user->id,
            'title' => 'Buscador sensible a mayúsculas',
            'category' => 'marketplace',
            'severity' => 'medium',
            'description' => 'No encuentra resultados si se escribe con tildes.',
            'status' => 'open',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.bug-reports.update', $report), [
            'status' => 'resolved',
            'admin_notes' => 'Se corrigió la consulta LIKE agregando normalización de cadenas.',
        ]);

        $response->assertSessionHas('status');
        $report->refresh();

        $this->assertEquals('resolved', $report->status);
        $this->assertEquals('Se corrigió la consulta LIKE agregando normalización de cadenas.', $report->admin_notes);
        $this->assertEquals($admin->id, $report->resolved_by);
        $this->assertNotNull($report->resolved_at);

        // Se verifica que el usuario que reportó recibió notificación de resolución
        $userNotification = SystemNotification::where('user_id', $user->id)->where('type', 'bug_resolved')->first();
        $this->assertNotNull($userNotification);
        $this->assertStringContainsString('Reporte de Error Resuelto', $userNotification->title);
    }

    public function test_admin_can_delete_bug_report(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $fakeImage = UploadedFile::fake()->create('report.png', 200, 'image/png');
        $path = $fakeImage->store('bug-reports', 'local');

        $report = BugReport::create([
            'title' => 'Reporte spam para eliminar',
            'category' => 'other',
            'severity' => 'low',
            'description' => 'Spam test',
            'screenshot_path' => $path,
            'status' => 'dismissed',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.bug-reports.destroy', $report));
        $response->assertRedirect(route('admin.bug-reports.index'));

        $this->assertDatabaseMissing('bug_reports', ['id' => $report->id]);
        Storage::disk('local')->assertMissing($path);
    }
}
