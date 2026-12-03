<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemPricingAndPurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_create_library_with_individual_item_prices(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $seller = User::factory()->create();
        $cat = Category::create(['name' => 'Audio', 'slug' => 'audio']);

        $response = $this->actingAs($seller)->post(route('products.store'), [
            'title' => 'Synthwave Beats Pack',
            'category_id' => $cat->id,
            'type_label' => 'Audio WAV',
            'price' => 50.00,
            'description' => 'Collection of 2 synth tracks',
            'cover_image' => UploadedFile::fake()->create('cover.jpg', 500, 'image/jpeg'),
            'items' => [
                [
                    'title' => 'Beat Alpha',
                    'type_label' => 'WAV',
                    'price' => 20.00,
                    'file' => UploadedFile::fake()->create('alpha.mp3', 2000, 'audio/mpeg'),
                ],
                [
                    'title' => 'Beat Beta',
                    'type_label' => 'WAV',
                    'price' => 35.00,
                    'file' => UploadedFile::fake()->create('beta.mp3', 2000, 'audio/mpeg'),
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'title' => 'Synthwave Beats Pack',
            'price' => 50.00,
        ]);

        $this->assertDatabaseHas('product_items', [
            'title' => 'Beat Alpha',
            'price' => 20.00,
        ]);

        $this->assertDatabaseHas('product_items', [
            'title' => 'Beat Beta',
            'price' => 35.00,
        ]);
    }

    public function test_user_can_buy_individual_item(): void
    {
        Storage::fake('local');

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(100.00, 'deposit', 'Deposit');

        $cat = Category::create(['name' => 'Audio', 'slug' => 'audio-2']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Synth Collection',
            'slug' => 'synth-collection',
            'price' => 40.00,
            'status' => 'published',
        ]);

        $pathAlpha = 'products/items/alpha.mp3';
        Storage::disk('local')->put($pathAlpha, 'content alpha');

        $itemAlpha = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Solo Melody',
            'type_label' => 'Audio',
            'file_path' => $pathAlpha,
            'file_name' => 'alpha.mp3',
            'file_size' => 1000,
            'disk' => 'local',
            'price' => 15.00,
            'status' => 'published',
        ]);

        $pathBeta = 'products/items/beta.mp3';
        Storage::disk('local')->put($pathBeta, 'content beta');

        $itemBeta = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Solo Bass',
            'type_label' => 'Audio',
            'file_path' => $pathBeta,
            'file_name' => 'beta.mp3',
            'file_size' => 1000,
            'disk' => 'local',
            'price' => 25.00,
            'status' => 'published',
        ]);

        // Buyer buys ONLY itemAlpha ($15.00)
        $response = $this->actingAs($buyer)->post(route('purchase.buy-item', $itemAlpha));
        $response->assertSessionHas('status');

        // Check Buyer Wallet: 100 - 15 = 85
        $this->assertEquals(85.00, (float) $buyer->fresh()->getWallet()->balance);

        // Check Seller Earnings (separated from credits): 15 - 1.50 (10% fee) = 13.50
        $this->assertEquals(13.50, (float) $seller->fresh()->getWallet()->earnings_balance);
        $this->assertEquals(0.00, (float) $seller->fresh()->getWallet()->balance);

        // Check Purchase record
        $this->assertDatabaseHas('purchases', [
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'product_item_id' => $itemAlpha->id,
            'price_paid' => 15.00,
            'seller_earnings' => 13.50,
            'platform_fee' => 1.50,
        ]);

        // Verify Buyer can download itemAlpha
        $this->assertTrue($buyer->hasPurchasedItem($itemAlpha->id));
        $downloadRes = $this->actingAs($buyer)->get(route('purchase.download-item', $itemAlpha));
        $downloadRes->assertOk();

        // Verify Buyer CANNOT download itemBeta
        $this->assertFalse($buyer->hasPurchasedItem($itemBeta->id));
        $downloadBetaRes = $this->actingAs($buyer)->get(route('purchase.download-item', $itemBeta));
        $downloadBetaRes->assertForbidden();
    }

    public function test_full_library_purchase_grants_access_to_all_items(): void
    {
        Storage::fake('local');

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(100.00, 'deposit', 'Deposit');

        $cat = Category::create(['name' => 'Loops', 'slug' => 'loops-test']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Master Drum Kit',
            'slug' => 'master-drum-kit',
            'price' => 30.00,
            'status' => 'published',
        ]);

        $pathAlpha = 'products/items/track.mp3';
        Storage::disk('local')->put($pathAlpha, 'content track');

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Master Track',
            'type_label' => 'Audio',
            'file_path' => $pathAlpha,
            'file_name' => 'track.mp3',
            'file_size' => 1000,
            'disk' => 'local',
            'price' => 20.00,
            'status' => 'published',
        ]);

        // Buy entire product library
        $response = $this->actingAs($buyer)->post(route('purchase.buy', $product));
        $response->assertRedirect(route('library.index'));

        // Check hasPurchasedItem is true via parent library purchase
        $this->assertTrue($buyer->fresh()->hasPurchasedItem($item->id));

        $downloadRes = $this->actingAs($buyer)->get(route('purchase.download-item', $item));
        $downloadRes->assertOk();
    }

    public function test_cannot_buy_blocked_item(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(50.00, 'deposit', 'Deposit');

        $cat = Category::create(['name' => 'Effects', 'slug' => 'effects-test']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Blocked Collection',
            'slug' => 'blocked-collection',
            'price' => 30.00,
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Infringing Item',
            'type_label' => 'Audio',
            'file_path' => 'dummy.mp3',
            'price' => 10.00,
            'status' => 'blocked',
            'moderation_reason' => 'Copyright violation',
        ]);

        $response = $this->actingAs($buyer)->post(route('purchase.buy-item', $item));
        $response->assertSessionHasErrors(['error']);

        $this->assertEquals(50.00, (float) $buyer->fresh()->getWallet()->balance);
    }
}
