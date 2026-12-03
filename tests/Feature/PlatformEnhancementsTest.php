<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FcmToken;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\SavedProduct;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\RecommendationService;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Rubix\ML\Classifiers\KNearestNeighbors;
use Tests\TestCase;

class PlatformEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleProduct(User $creator, array $overrides = []): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'sounds'],
            ['name' => 'Sounds', 'description' => 'Sounds']
        );

        return Product::create(array_merge([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Cyber Synth Pack',
            'slug' => 'cyber-synth-pack-'.uniqid(),
            'description' => 'High quality synth loops.',
            'price' => 25.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'disk' => 'local',
            'status' => 'published',
        ], $overrides));
    }

    public function test_spaces_public_url_uses_endeti_root_folder(): void
    {
        config()->set('filesystems.disks.spaces.key', 'test-key');
        config()->set('filesystems.disks.spaces.secret', 'test-secret');
        config()->set('filesystems.disks.spaces.bucket', 'cdn-odysonn');
        config()->set('filesystems.disks.spaces.root', 'endeti');
        config()->set('filesystems.disks.spaces.url', 'https://cdn-odysonn.nyc3.digitaloceanspaces.com');

        $url = MediaStorage::publicUrl('products/covers/demo.jpg');

        $this->assertSame('https://cdn-odysonn.nyc3.digitaloceanspaces.com/endeti/products/covers/demo.jpg', $url);
    }

    public function test_full_library_download_generates_zip_from_items_when_no_single_archive(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('products/items/kick.wav', 'RIFF-TEST-WAV-DATA');
        Storage::disk('local')->put('products/items/snare.wav', 'RIFF-SNARE-DATA');

        $creator = User::factory()->create();
        $buyer = User::factory()->create();
        $product = $this->createSampleProduct($creator, ['download_file_path' => null]);

        ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Kick 01',
            'type_label' => 'WAV',
            'price' => 5.00,
            'file_path' => 'products/items/kick.wav',
            'file_name' => 'kick.wav',
            'file_size_bytes' => 18,
            'disk' => 'local',
            'order' => 1,
            'status' => 'published',
        ]);

        ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Snare 01',
            'type_label' => 'WAV',
            'price' => 5.00,
            'file_path' => 'products/items/snare.wav',
            'file_name' => 'snare.wav',
            'file_size_bytes' => 15,
            'disk' => 'local',
            'order' => 2,
            'status' => 'published',
        ]);

        Purchase::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $creator->id,
            'product_id' => $product->id,
            'price_paid' => 25.00,
            'platform_fee' => 2.50,
            'seller_earnings' => 22.50,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($buyer)->get(route('purchase.download', $product));

        $response->assertOk();
        $this->assertStringContainsString('.zip', (string) $response->headers->get('content-disposition'));
    }

    public function test_admin_can_download_blocked_item_and_item_purchase_increments_sales_count(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('products/items/loop.wav', 'LOOP-DATA');

        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(50.00, 'deposit', 'Test deposit');

        $product = $this->createSampleProduct($creator);
        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Vocal Loop',
            'type_label' => 'WAV',
            'price' => 10.00,
            'file_path' => 'products/items/loop.wav',
            'file_name' => 'loop.wav',
            'file_size_bytes' => 9,
            'disk' => 'local',
            'order' => 1,
            'status' => 'published',
        ]);

        $this->actingAs($buyer)->post(route('purchase.buy-item', $item))->assertRedirect();
        $this->assertSame(1, $product->fresh()->sales_count);

        $item->update(['status' => 'blocked']);
        $this->actingAs($buyer)->get(route('purchase.download-item', $item))->assertForbidden();
        $this->actingAs($admin)->get(route('purchase.download-item', $item))->assertOk();
    }

    public function test_soft_deletes_preserve_purchase_receipt_and_blocked_profile_returns_404(): void
    {
        $creator = User::factory()->create(['username' => 'creator_soft']);
        $buyer = User::factory()->create();
        $product = $this->createSampleProduct($creator);

        $purchase = Purchase::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $creator->id,
            'product_id' => $product->id,
            'price_paid' => 25.00,
            'platform_fee' => 2.50,
            'seller_earnings' => 22.50,
            'status' => 'completed',
        ]);

        // Creator deletes product -> soft deleted, receipt still loads cleanly!
        $this->actingAs($creator)->delete(route('products.destroy', $product))->assertRedirect(route('creator.libraries'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->actingAs($buyer)->get(route('library.receipt', $purchase))->assertOk()->assertSee('Cyber Synth Pack');

        // Blocked user profile returns 404 to normal visitors, 200 to admin
        $creator->block('Spam');
        $this->get(route('user.profile', 'creator_soft'))->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('user.profile', 'creator_soft'))->assertOk();
    }

    public function test_admin_toggle_product_status_uses_hidden_instead_of_archived(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $product = $this->createSampleProduct($creator);

        $this->actingAs($admin)->post(route('admin.products.toggle', $product))->assertRedirect();
        $this->assertSame('hidden', $product->fresh()->status);
    }

    public function test_creator_can_edit_library_and_update_item(): void
    {
        $creator = User::factory()->create();
        $product = $this->createSampleProduct($creator);
        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Old Item',
            'type_label' => 'WAV',
            'price' => 3.00,
            'file_path' => 'products/items/old.wav',
            'file_name' => 'old.wav',
            'file_size_bytes' => 10,
            'disk' => 'local',
            'order' => 1,
            'status' => 'published',
        ]);

        $this->actingAs($creator)->get(route('products.edit', $product))->assertOk();

        $this->actingAs($creator)->put(route('products.update', $product), [
            'title' => 'Updated Synth Pack',
            'category_id' => $product->category_id,
            'type_label' => 'Sound',
            'price' => 39.99,
            'description' => 'Updated description',
        ])->assertRedirect(route('creator.libraries'));

        $this->assertSame('Updated Synth Pack', $product->fresh()->title);
        $this->assertSame('39.99', (string) $product->fresh()->price);

        $this->actingAs($creator)->put(route('products.items.update', $item), [
            'title' => 'Renamed Item',
            'type_label' => 'Loop',
            'price' => 7.50,
            'description' => '128 BPM',
        ])->assertRedirect();

        $this->assertSame('Renamed Item', $item->fresh()->title);
    }

    public function test_saved_products_comments_following_legal_and_csv_exports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $fan = User::factory()->create();
        $product = $this->createSampleProduct($creator);

        // Save toggle
        $saveRes = $this->actingAs($fan)->postJson(route('products.save', $product));
        $saveRes->assertOk()->assertJson(['success' => true, 'saved' => true, 'saves_count' => 1]);
        $this->assertTrue(SavedProduct::where('user_id', $fan->id)->where('product_id', $product->id)->exists());

        $this->actingAs($fan)->get(route('saved.index'))->assertOk()->assertSee($product->title);

        // Comment + Rating + Creator notification
        $commentRes = $this->actingAs($fan)->postJson(route('products.comments.store', $product), [
            'body' => 'Increíble calidad de sonido!',
            'rating' => 5,
        ]);
        $commentRes->assertCreated()->assertJson(['success' => true]);
        $commentId = $commentRes->json('comment.id');
        $this->assertDatabaseHas('product_comments', ['id' => $commentId, 'rating' => 5]);
        $this->assertDatabaseHas('system_notifications', ['user_id' => $creator->id, 'type' => 'comment']);

        // Delete comment
        $this->actingAs($fan)->deleteJson(route('products.comments.destroy', $commentId))
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('product_comments', ['id' => $commentId]);

        // Following feed
        $fan->follow($creator);
        $this->actingAs($fan)->get(route('marketplace.following'))->assertOk()->assertSee($product->title);

        // CSV Exports
        $this->actingAs($admin)->get(route('admin.export.sales'))->assertOk();
        $this->actingAs($creator)->get(route('creator.export.sales'))->assertOk();

        // Legal pages
        $this->get(route('legal.terms'))->assertOk();
        $this->get(route('legal.privacy'))->assertOk();
        $this->get(route('legal.license'))->assertOk();
        $this->get(route('legal.help'))->assertOk();
    }

    public function test_apinator_auth_and_admin_realtime_socket_toggle(): void
    {
        config()->set('services.apinator.app_id', 'app-id-test');
        config()->set('services.apinator.key', 'app_test_key');
        config()->set('services.apinator.secret', 'secret_test_value');
        config()->set('services.apinator.cluster', 'us');

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        PlatformSetting::setRealtimeEnabled(true);

        // Auth for own private channel succeeds
        $this->actingAs($user)->postJson(route('apinator.auth'), [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-user.'.$user->id,
        ])->assertOk()->assertJsonStructure(['auth']);

        // Auth for someone else's private channel is forbidden
        $this->actingAs($user)->postJson(route('apinator.auth'), [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-user.'.$admin->id,
        ])->assertForbidden();

        // Auth for global presence channel succeeds
        $this->actingAs($user)->postJson(route('apinator.auth'), [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-edenti-online',
        ])->assertOk()->assertJsonStructure(['auth', 'channel_data']);

        // Admin disables socket globally
        $this->actingAs($admin)->postJson(route('admin.settings.realtime.toggle'), ['enabled' => false])
            ->assertOk()
            ->assertJson(['success' => true, 'enabled' => false, 'online_users' => 0]);

        $this->assertFalse(PlatformSetting::realtimeEnabled());

        // Channel auth now rejected while socket is OFF
        $this->actingAs($user)->postJson(route('apinator.auth'), [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-edenti-online',
        ])->assertForbidden();

        // Admin online users API returns disabled status
        $this->actingAs($admin)->getJson(route('admin.api.online-users'))
            ->assertOk()
            ->assertJson(['enabled' => false, 'online_users' => 0]);
    }

    public function test_firebase_fcm_token_registration_and_dynamic_service_worker(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('push.tokens.store'), [
            'token' => 'fcm-test-token-123456',
            'device_name' => 'Chrome Desktop',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertTrue(FcmToken::where('user_id', $user->id)->where('token', 'fcm-test-token-123456')->exists());

        $this->actingAs($user)->deleteJson(route('push.tokens.destroy'), [
            'token' => 'fcm-test-token-123456',
        ])->assertOk();

        $this->assertFalse(FcmToken::where('token', 'fcm-test-token-123456')->exists());

        $sw = $this->get('/firebase-messaging-sw.js');
        $sw->assertOk();
        $this->assertStringContainsString('application/javascript', (string) $sw->headers->get('content-type'));
        $sw->assertSee('firebase-messaging-compat.js');
    }

    public function test_liking_product_or_item_and_saving_notifies_creator_only(): void
    {
        $creator = User::factory()->create();
        $fan = User::factory()->create();
        $product = $this->createSampleProduct($creator);
        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Bass Drop',
            'type_label' => 'WAV',
            'price' => 4.00,
            'file_path' => 'products/items/bass.wav',
            'file_name' => 'bass.wav',
            'file_size_bytes' => 10,
            'disk' => 'local',
            'order' => 1,
            'status' => 'published',
        ]);

        // Fan likes product -> notifies creator
        $this->actingAs($fan)->postJson(route('products.like', $product))->assertOk();
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $creator->id,
            'type' => 'like',
            'title' => '¡Nuevo Me gusta!',
        ]);

        // Fan likes item -> notifies creator
        $this->actingAs($fan)->postJson(route('items.like', $item))->assertOk();
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $creator->id,
            'type' => 'like',
            'title' => '¡Nuevo Me gusta en tu ítem!',
        ]);

        // Fan saves product -> notifies creator
        $this->actingAs($fan)->postJson(route('products.save', $product))->assertOk();
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $creator->id,
            'type' => 'save',
            'title' => '¡Guardaron tu librería!',
        ]);

        // Creator liking their own product does NOT create an extra notification
        $countBefore = SystemNotification::where('user_id', $creator->id)->count();
        $this->actingAs($creator)->postJson(route('products.like', $product))->assertOk();
        $this->assertSame($countBefore, SystemNotification::where('user_id', $creator->id)->count());
    }

    public function test_following_carousel_filters_libraries_by_selected_followed_creator(): void
    {
        $fan = User::factory()->create();
        $creatorOne = User::factory()->create(['name' => 'Alpha Beats', 'username' => 'alpha_beats']);
        $creatorTwo = User::factory()->create(['name' => 'Beta Loops', 'username' => 'beta_loops']);

        $productOne = $this->createSampleProduct($creatorOne, ['title' => 'Alpha Exclusive Pack']);
        $productTwo = $this->createSampleProduct($creatorTwo, ['title' => 'Beta Exclusive Pack']);

        $fan->follow($creatorOne);
        $fan->follow($creatorTwo);

        // Home shows followed creators carousel
        $this->actingAs($fan)->get(route('home'))
            ->assertOk()
            ->assertSee('@alpha_beats')
            ->assertSee('@beta_loops');

        // /following without filter shows both creators' libraries
        $this->actingAs($fan)->get(route('marketplace.following'))
            ->assertOk()
            ->assertSee($productOne->title)
            ->assertSee($productTwo->title);

        // /following?creator=alpha_beats shows ONLY creatorOne's libraries
        $this->actingAs($fan)->get(route('marketplace.following', ['creator' => 'alpha_beats']))
            ->assertOk()
            ->assertSee($productOne->title)
            ->assertDontSee($productTwo->title);
    }

    public function test_recommendation_engine_learns_from_user_and_serves_filtered_infinite_home_feed(): void
    {
        $this->assertTrue(class_exists(KNearestNeighbors::class));

        $soundsCat = Category::firstOrCreate(['slug' => 'sounds'], ['name' => 'Sounds']);
        $imageCat = Category::firstOrCreate(['slug' => 'image'], ['name' => 'Image']);

        $soundCreator = User::factory()->create(['name' => 'Sound Guru', 'username' => 'sound_guru']);
        $imageCreator = User::factory()->create(['name' => 'Visual Pro', 'username' => 'visual_pro']);
        $learner = User::factory()->create();

        $soundPack = Product::create([
            'user_id' => $soundCreator->id,
            'category_id' => $soundsCat->id,
            'title' => 'Analog Synth Essentials',
            'slug' => 'analog-synth-'.uniqid(),
            'price' => 15.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'disk' => 'local',
            'status' => 'published',
        ]);

        $soundPackTwo = Product::create([
            'user_id' => $soundCreator->id,
            'category_id' => $soundsCat->id,
            'title' => 'Analog Bass Loops',
            'slug' => 'analog-bass-'.uniqid(),
            'price' => 12.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'disk' => 'local',
            'status' => 'published',
        ]);

        $imagePack = Product::create([
            'user_id' => $imageCreator->id,
            'category_id' => $imageCat->id,
            'title' => 'Editorial Poster Mockups',
            'slug' => 'editorial-poster-'.uniqid(),
            'price' => 45.00,
            'items_count' => 1,
            'type_label' => 'Image',
            'disk' => 'local',
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $soundPack->id,
            'title' => 'Warm Pad Loop',
            'type_label' => 'WAV',
            'price' => 4.00,
            'file_path' => 'products/items/pad.wav',
            'file_name' => 'pad.wav',
            'file_size_bytes' => 12,
            'disk' => 'local',
            'order' => 1,
            'status' => 'published',
        ]);

        // Record interactions in Sounds category (like + preview endpoint)
        $this->actingAs($learner)->postJson(route('products.like', $soundPack))->assertOk();
        $this->actingAs($learner)->postJson(route('interactions.record'), [
            'event' => 'preview',
            'target_type' => 'item',
            'target_id' => $item->id,
        ])->assertOk()->assertJson(['recorded' => true]);

        $this->assertDatabaseHas('user_interactions', [
            'user_id' => $learner->id,
            'event' => 'like',
            'category_id' => $soundsCat->id,
        ]);

        // RecommendationService ranks Sounds library higher than Image library for this user
        $feed = app(RecommendationService::class)->homeFeed($learner, null, ['type' => 'libraries'], 1, 10);
        $orderedIds = collect($feed['entries'])->map(fn ($e) => $e['model']->id)->all();
        $this->assertLessThan(
            array_search($imagePack->id, $orderedIds, true),
            array_search($soundPackTwo->id, $orderedIds, true)
        );

        // Infinite scroll endpoint supports mixed + type filters
        $this->actingAs($learner)->getJson(route('home.feed', ['type' => 'all', 'page' => 1]))
            ->assertOk()
            ->assertJsonStructure(['html', 'has_more', 'next_page', 'total', 'profile_summary']);

        $this->actingAs($learner)->getJson(route('home.feed', ['type' => 'items', 'category' => 'sounds']))
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->actingAs($learner)->getJson(route('home.feed', ['type' => 'creators']))
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_complete_the_pack_discount_negative_feedback_and_creator_analytics(): void
    {
        $creator = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(100.00, 'deposit', 'Initial credits');

        $product = $this->createSampleProduct($creator, ['title' => 'Complete Bundle Pack', 'price' => 25.00]);
        $item1 = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Item One',
            'type_label' => 'WAV',
            'price' => 6.00,
            'file_path' => 'products/items/i1.wav',
            'file_name' => 'i1.wav',
            'file_size_bytes' => 10,
            'disk' => 'local',
            'order' => 1,
            'status' => 'published',
        ]);
        $item2 = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Item Two',
            'type_label' => 'WAV',
            'price' => 4.00,
            'file_path' => 'products/items/i2.wav',
            'file_name' => 'i2.wav',
            'file_size_bytes' => 10,
            'disk' => 'local',
            'order' => 2,
            'status' => 'published',
        ]);

        // 1. View & Preview signals for creator analytics
        $this->actingAs($buyer)->get(route('marketplace.show', $product))->assertOk();
        $this->actingAs($buyer)->postJson(route('interactions.record'), [
            'event' => 'preview',
            'target_type' => 'item',
            'target_id' => $item1->id,
        ])->assertOk();

        // 2. Buy 2 individual items ($6 + $4 = $10 spent -> wallet $90)
        $this->actingAs($buyer)->post(route('purchase.buy-item', $item1))->assertRedirect();
        $this->actingAs($buyer)->post(route('purchase.buy-item', $item2))->assertRedirect();
        $this->assertEquals(90.00, (float) $buyer->getWallet()->fresh()->balance);

        // Product page now displays "Completa el Pack" credit of $10.00
        $this->actingAs($buyer)->get(route('marketplace.show', $product))
            ->assertOk()
            ->assertSee('Completa el Pack')
            ->assertSee('$15.00');

        // Buying full pack deducts ONLY $15.00 ($25 - $10 already paid -> wallet $75)
        $this->actingAs($buyer)->post(route('purchase.buy', $product))->assertRedirect(route('library.index'));
        $this->assertEquals(75.00, (float) $buyer->getWallet()->fresh()->balance);

        // Mi Librería renders cleanly
        $this->actingAs($buyer)->get(route('library.index'))->assertOk()->assertSee('Complete Bundle Pack');

        // 3. Creator analytics shows views, previews, sales & conversion on both creator views
        $this->actingAs($creator)->get(route('creator.libraries'))
            ->assertOk()
            ->assertSee('Vistas Totales')
            ->assertSee('Previews Reproducidos')
            ->assertSee('Tasa de Conversión');

        $this->actingAs($creator)->get(route('creator.sales'))
            ->assertOk()
            ->assertSee('Analítica Avanzada por Librería')
            ->assertSee('Complete Bundle Pack');

        // 4. Negative feedback ("No me interesa") hides library & undo restores it
        $otherProduct = $this->createSampleProduct($creator, ['title' => 'Disliked Pack']);
        $this->actingAs($buyer)->postJson(route('interactions.record'), [
            'event' => 'dislike',
            'target_type' => 'product',
            'target_id' => $otherProduct->id,
        ])->assertOk()->assertJson(['recorded' => true]);

        $feedAfterDislike = app(RecommendationService::class)->homeFeed($buyer, null, ['type' => 'libraries'], 1, 20);
        $idsAfterDislike = collect($feedAfterDislike['entries'])->map(fn ($e) => $e['model']->id)->all();
        $this->assertNotContains($otherProduct->id, $idsAfterDislike);

        $this->actingAs($buyer)->postJson(route('interactions.record'), [
            'event' => 'undo_dislike',
            'target_type' => 'product',
            'target_id' => $otherProduct->id,
        ])->assertOk()->assertJson(['recorded' => true, 'undone' => true]);

        $feedAfterUndo = app(RecommendationService::class)->homeFeed($buyer, null, ['type' => 'libraries'], 1, 20);
        $idsAfterUndo = collect($feedAfterUndo['entries'])->map(fn ($e) => $e['model']->id)->all();
        $this->assertContains($otherProduct->id, $idsAfterUndo);
    }
}
