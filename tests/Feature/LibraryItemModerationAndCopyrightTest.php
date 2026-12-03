<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CopyrightClaim;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryItemModerationAndCopyrightTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_upload_library_with_multiple_items_without_root_zip(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $seller = User::factory()->create();
        $cat = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);

        $this->actingAs($seller);

        $response = $this->post(route('products.store'), [
            'title' => 'Vintage Drum Master Pack',
            'category_id' => $cat->id,
            'type_label' => 'Sounds',
            'price' => 35.00,
            'description' => 'Colección de baterías vintage.',
            'cover_image' => UploadedFile::fake()->create('cover.jpg', 500, 'image/jpeg'),
            'items' => [
                [
                    'title' => 'Kick Vintage 808',
                    'type_label' => 'Audio WAV',
                    'file' => UploadedFile::fake()->create('kick.wav', 1024),
                ],
                [
                    'title' => 'Snare Punch Pack',
                    'type_label' => 'ZIP Pack',
                    'file' => UploadedFile::fake()->create('snares.zip', 2048),
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'title' => 'Vintage Drum Master Pack',
            'items_count' => 2,
            'user_id' => $seller->id,
            'download_file_path' => null, // Ya no requiere zip root
        ]);

        $product = Product::where('title', 'Vintage Drum Master Pack')->first();
        $this->assertCount(2, $product->items);
        $this->assertDatabaseHas('product_items', [
            'product_id' => $product->id,
            'title' => 'Kick Vintage 808',
            'status' => 'published',
        ]);
    }

    public function test_buyer_can_download_items_and_blocked_items_are_inaccessible(): void
    {
        Storage::fake('local');

        $seller = User::factory()->create();
        $cat = Category::create(['name' => 'Loops', 'slug' => 'loops']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Guitar Loops',
            'slug' => 'guitar-loops',
            'price' => 20.00,
            'status' => 'published',
        ]);

        $fakePath = 'products/items/guitar1.wav';
        Storage::disk('local')->put($fakePath, 'dummy audio content');

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Spanish Guitar Lead',
            'type_label' => 'Audio WAV',
            'file_path' => $fakePath,
            'file_name' => 'guitar1.wav',
            'disk' => 'local',
            'status' => 'published',
        ]);

        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(50.00, 'deposit', 'Saldo');
        $this->actingAs($buyer);

        // Sin comprar, no puede descargar
        $failResponse = $this->get(route('purchase.download-item', $item));
        $failResponse->assertStatus(403);

        // Compra el producto
        $this->post(route('purchase.buy', $product))->assertRedirect(route('library.index'));

        // Ahora sí puede descargar el ítem
        $successResponse = $this->get(route('purchase.download-item', $item));
        $successResponse->assertOk();

        // Si el ítem es bloqueado por moderación, ya no se puede descargar
        $item->update(['status' => 'blocked', 'moderation_reason' => 'Sample no autorizado']);
        $blockedResponse = $this->get(route('purchase.download-item', $item));
        $blockedResponse->assertStatus(403);
    }

    public function test_admin_can_block_library_and_hidden_from_marketplace(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'user']);
        $cat = Category::create(['name' => 'Image', 'slug' => 'image']);

        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Infringing Logo Pack',
            'slug' => 'infringing-logo-pack',
            'price' => 15.00,
            'status' => 'published',
        ]);

        $this->actingAs($admin);

        // Admin bloquea la librería
        $response = $this->post(route('admin.libraries.status', $product), [
            'status' => 'blocked',
            'moderation_reason' => 'Plagio de marca registrada',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertTrue($product->fresh()->isBlocked());
        $this->assertEquals('Plagio de marca registrada', $product->fresh()->moderation_reason);

        // Un usuario común no puede ver la librería bloqueada en el marketplace
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser);

        $viewResponse = $this->get(route('marketplace.show', $product));
        $viewResponse->assertStatus(403);

        // Intentar comprarla arroja error
        $regularUser->getWallet()->credit(50.00, 'deposit', 'Saldo');
        $buyResponse = $this->post(route('purchase.buy', $product));
        $buyResponse->assertSessionHasErrors('error');
    }

    /* Deshabilitado temporalmente: módulo de reclamaciones y apelaciones comentado
    public function test_copyright_claim_submission_and_admin_uphold_and_block(): void
    {
        $seller = User::factory()->create();
        $cat = Category::create(['name' => 'Music', 'slug' => 'music']);

        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Trap Beat Tape',
            'slug' => 'trap-beat-tape',
            'price' => 50.00,
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Beat Hit 140bpm',
            'type_label' => 'Audio WAV',
            'file_path' => 'demo.wav',
            'status' => 'published',
        ]);

        // 1. Reclamante envía reporte DMCA de infracción de derechos
        $claimResponse = $this->post(route('copyright.store'), [
            'product_id' => $product->id,
            'product_item_id' => $item->id,
            'claimant_name' => 'Metro Producer LLC',
            'claimant_email' => 'legal@metrobeats.com',
            'claimant_type' => 'owner',
            'claimant_company' => 'Metro Records',
            'original_work_title' => 'Original Dark Trap 2023',
            'original_work_url' => 'https://open.spotify.com/track/123456',
            'infringement_type' => 'unauthorized_sample',
            'description' => 'El beat contiene mi melodía original completa sin autorización entre 0:00 y 1:30.',
            'signature' => 'Metro Producer',
            'good_faith_confirmed' => '1',
        ]);

        $claimResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('copyright_claims', [
            'product_id' => $product->id,
            'product_item_id' => $item->id,
            'claimant_email' => 'legal@metrobeats.com',
            'status' => 'pending',
        ]);

        $claim = CopyrightClaim::first();

        // 2. Admin revisa y acepta la reclamación, bloqueando el ítem de inmediato
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $resolveResponse = $this->post(route('admin.copyright.resolve', $claim), [
            'action' => 'uphold_and_block',
            'admin_notes' => 'Infracción verificada con enlace de Spotify.',
        ]);

        $resolveResponse->assertRedirect(route('admin.copyright.index'));

        // El ítem debe haber sido bloqueado
        $this->assertTrue($item->fresh()->isBlocked());
        $this->assertEquals('upheld', $claim->fresh()->status);
        $this->assertEquals($admin->id, $claim->fresh()->resolved_by);

        // 3. Vendedor envía contra-notificación
        $this->actingAs($seller);
        $counterResponse = $this->post(route('copyright.counter', $claim), [
            'counter_claim_text' => 'Tengo licencia exclusiva de uso de los samples adquirida en Splice en 2024.',
        ]);

        $counterResponse->assertSessionHasNoErrors();
        $this->assertEquals('counter_claimed', $claim->fresh()->status);
        $this->assertNotNull($claim->fresh()->counter_claim_text);
    }
    */
}
