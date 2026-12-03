<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CopyrightClaim;
use App\Models\News;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatorPortalAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_view_sales_dashboard(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();

        $cat = Category::create(['name' => 'Audio', 'slug' => 'audio-sales']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Mega Pack',
            'slug' => 'mega-pack',
            'price' => 50.00,
            'status' => 'published',
        ]);

        Purchase::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'price_paid' => 50.00,
            'platform_fee' => 5.00,
            'seller_earnings' => 45.00,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($seller)->get(route('creator.sales'));
        $response->assertOk();
        $response->assertSee('Mega Pack');
        $response->assertSee('45.00');
    }

    public function test_creator_can_toggle_library_visibility(): void
    {
        $seller = User::factory()->create();
        $cat = Category::create(['name' => 'Design', 'slug' => 'design-vis']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Graphic Pack',
            'slug' => 'graphic-pack',
            'price' => 30.00,
            'status' => 'published',
        ]);

        $response = $this->actingAs($seller)->post(route('creator.libraries.visibility', $product));
        $response->assertSessionHas('status');
        $this->assertEquals('hidden', $product->fresh()->status);

        // Toggle back to published
        $this->actingAs($seller)->post(route('creator.libraries.visibility', $product));
        $this->assertEquals('published', $product->fresh()->status);
    }

    /* Deshabilitado temporalmente: módulo de reclamaciones y apelaciones comentado
    public function test_creator_can_submit_appeal_for_copyright_claim(): void
    {
        Storage::fake('local');

        $seller = User::factory()->create();
        $cat = Category::create(['name' => 'Loops', 'slug' => 'loops-claims']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Trap Loops',
            'slug' => 'trap-loops',
            'price' => 25.00,
            'status' => 'blocked',
        ]);

        $claim = CopyrightClaim::create([
            'product_id' => $product->id,
            'claimant_name' => 'Sony Music Legal',
            'claimant_email' => 'dmca@sony.test',
            'claimant_type' => 'owner',
            'original_work_title' => 'Trap Beat 2024',
            'original_work_url' => 'https://youtube.com/watch?v=123',
            'infringement_type' => 'audio_theft',
            'description' => 'Contiene un sample no autorizado de nuestra propiedad registrada.',
            'signature' => 'Sony Legal Dept',
            'good_faith_confirmed' => true,
            'status' => 'upheld',
        ]);

        $this->actingAs($seller);

        $response = $this->post(route('creator.claims.appeal', $claim), [
            'counter_claim_text' => 'Cuento con la licencia comercial de autor extendida comprada en 2025 para el uso y reventa de estos stems.',
            'appeal_evidence' => UploadedFile::fake()->create('licencia.pdf', 500, 'application/pdf'),
        ]);

        $response->assertSessionHas('status');

        $claim->refresh();
        $this->assertEquals('counter_claimed', $claim->status);
        $this->assertNotNull($claim->counter_claim_text);
        $this->assertNotNull($claim->counter_claim_evidence_path);

        // Verifica que se generó una notificación para el creador
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $seller->id,
            'type' => 'appeal',
        ]);
    }

    public function test_admin_can_resolve_appeal_and_restore_content(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create();

        $cat = Category::create(['name' => 'Vocals', 'slug' => 'vocals-appeal']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Vocal Acapellas',
            'slug' => 'vocal-acapellas',
            'price' => 20.00,
            'status' => 'blocked',
        ]);

        $claim = CopyrightClaim::create([
            'product_id' => $product->id,
            'claimant_name' => 'Third Party Corp',
            'claimant_email' => 'legal@thirdparty.test',
            'claimant_type' => 'owner',
            'original_work_title' => 'Original Track',
            'original_work_url' => 'https://spotify.com/track/123',
            'description' => 'Uso indebido de voz.',
            'signature' => 'Third Party',
            'good_faith_confirmed' => true,
            'status' => 'counter_claimed',
            'counter_claim_text' => 'Licencia adjunta y válida.',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.copyright.resolve', $claim), [
            'action' => 'accept_appeal',
            'admin_notes' => 'Se verificó la licencia y es auténtica.',
        ]);

        $response->assertRedirect(route('admin.copyright.index'));

        // El producto debe ser desbloqueado a 'published'
        $this->assertEquals('published', $product->fresh()->status);
        $this->assertEquals('rejected', $claim->fresh()->status);
        $this->assertEquals('appeal_accepted_restored', $claim->fresh()->resolution_action);

        // El vendedor debe recibir la notificación de éxito
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $seller->id,
            'type' => 'appeal',
        ]);
    }
    */

    public function test_notification_flow_and_api(): void
    {
        $user = User::factory()->create();

        $notif = NotificationService::send(
            $user,
            'system',
            'Prueba de notificación',
            'Mensaje de prueba para verificar API',
            route('home'),
            'bell'
        );

        $this->actingAs($user);

        // Test list notifications page
        $listRes = $this->get(route('notifications.index'));
        $listRes->assertOk();
        $listRes->assertSee('Prueba de notificación');

        // Test unread count API
        $apiRes = $this->get(route('notifications.unread-count'));
        $apiRes->assertOk()
            ->assertJson([
                'unread_count' => 1,
            ]);

        // Test mark all as read
        $readAllRes = $this->post(route('notifications.read-all'));
        $readAllRes->assertSessionHas('status');
        $this->assertTrue($notif->fresh()->isRead());
    }

    public function test_news_crud_and_public_feed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $this->actingAs($admin);

        // Crear noticia con notificación a todos
        $createRes = $this->post(route('admin.news.store'), [
            'title' => 'Nueva Función de Edenti 2026',
            'category' => 'Lanzamiento',
            'excerpt' => 'Anuncio sobre las nuevas herramientas.',
            'content' => 'Detalle completo del comunicado oficial para la comunidad.',
            'is_published' => 1,
            'notify_users' => 1,
        ]);

        $createRes->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', [
            'title' => 'Nueva Función de Edenti 2026',
            'category' => 'Lanzamiento',
            'is_published' => true,
        ]);

        // Todos los usuarios reciben la notificación
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $user->id,
            'type' => 'news',
        ]);

        // Vista pública de noticias
        $this->actingAs($user);
        $feedRes = $this->get(route('news.index'));
        $feedRes->assertOk();
        $feedRes->assertSee('Nueva Función de Edenti 2026');

        $news = News::where('title', 'Nueva Función de Edenti 2026')->first();
        $showRes = $this->get(route('news.show', $news->slug));
        $showRes->assertOk();
        $showRes->assertSee('Detalle completo del comunicado');
    }
}
