<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\User;
use App\Support\MediaPreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_preview_detects_audio_video_and_image_types(): void
    {
        $this->assertSame('audio', MediaPreview::detectType('products/previews/beat.mp3'));
        $this->assertSame('audio', MediaPreview::detectType('https://cdn.example.com/loop.WAV?v=2'));
        $this->assertSame('video', MediaPreview::detectType('products/previews/reel.mp4'));
        $this->assertSame('video', MediaPreview::detectType('https://cdn.example.com/clip.webm?token=abc'));
        $this->assertSame('image', MediaPreview::detectType('products/previews/artwork.webp'));
        $this->assertSame('image', MediaPreview::detectType('https://images.example.com/poster.JPG?w=800'));
        $this->assertNull(MediaPreview::detectType('products/archive.zip'));
        $this->assertNull(MediaPreview::detectType(null));
    }

    public function test_marketplace_show_renders_video_audio_and_image_previews_appropriately(): void
    {
        $creator = User::factory()->create();
        $videoCat = Category::create(['name' => 'Videos', 'slug' => 'videos', 'icon' => 'video']);

        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $videoCat->id,
            'title' => 'Cinema Motion Pack',
            'slug' => 'cinema-motion-pack',
            'price' => 30.00,
            'items_count' => 3,
            'type_label' => 'Video',
            'cover_image_path' => 'https://example.com/cover.jpg',
            'preview_file_path' => 'https://example.com/main-demo.mp4',
            'status' => 'published',
        ]);

        ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Intro Glitch Clip',
            'type_label' => 'MP4 Video',
            'price' => 10.00,
            'file_path' => 'products/items/clip.zip',
            'file_name' => 'clip.zip',
            'preview_file_path' => 'https://example.com/item-video.webm',
            'order' => 1,
            'status' => 'published',
        ]);

        ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Sub Bass Impact',
            'type_label' => 'WAV Audio',
            'price' => 5.00,
            'file_path' => 'products/items/impact.wav',
            'file_name' => 'impact.wav',
            'preview_file_path' => 'https://example.com/item-audio.mp3',
            'order' => 2,
            'status' => 'published',
        ]);

        ProductItem::create([
            'product_id' => $product->id,
            'title' => 'LUT Reference Still',
            'type_label' => 'PNG Still',
            'price' => 5.00,
            'file_path' => 'products/items/lut.cube',
            'file_name' => 'lut.cube',
            'preview_file_path' => 'https://example.com/item-image.png',
            'order' => 3,
            'status' => 'published',
        ]);

        $response = $this->get(route('marketplace.show', $product));
        $response->assertOk();
        $response->assertSee('Video Preview de la Librería');
        $response->assertSee('https://example.com/main-demo.mp4');
        $response->assertSee('Ver Video');
        $response->assertSee('https://example.com/item-video.webm');
        $response->assertSee('https://example.com/item-audio.mp3');
        $response->assertSee('Ver Imagen');
        $response->assertSee('https://example.com/item-image.png');
    }

    public function test_catalog_videos_images_and_sounds_render_matching_previews(): void
    {
        $creator = User::factory()->create();
        $soundsCat = Category::create(['name' => 'Sounds', 'slug' => 'sounds', 'icon' => 'music']);
        $imageCat = Category::create(['name' => 'Image', 'slug' => 'image', 'icon' => 'image']);
        $videosCat = Category::create(['name' => 'Videos', 'slug' => 'videos', 'icon' => 'video']);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $soundsCat->id,
            'title' => 'Analog Drums',
            'slug' => 'analog-drums',
            'price' => 20.00,
            'items_count' => 10,
            'type_label' => 'Sound',
            'cover_image_path' => 'https://example.com/drums.jpg',
            'preview_file_path' => 'https://example.com/drums.mp3',
            'status' => 'published',
        ]);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $imageCat->id,
            'title' => 'Neon Poster Kit',
            'slug' => 'neon-poster-kit',
            'price' => 15.00,
            'items_count' => 8,
            'type_label' => 'Image pack',
            'cover_image_path' => 'https://example.com/poster.jpg',
            'preview_file_path' => null,
            'status' => 'published',
        ]);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $videosCat->id,
            'title' => 'VFX Fire Overlays',
            'slug' => 'vfx-fire-overlays',
            'price' => 40.00,
            'items_count' => 12,
            'type_label' => 'Video VFX',
            'cover_image_path' => 'https://example.com/fire.jpg',
            'preview_file_path' => 'https://example.com/fire-demo.mp4',
            'status' => 'published',
        ]);

        $this->get(route('marketplace.category', 'sounds'))
            ->assertOk()
            ->assertSee('openMediaPreview')
            ->assertSee('https://example.com/drums.mp3');

        $this->get(route('marketplace.category', 'image'))
            ->assertOk()
            ->assertSee('openMediaPreview')
            ->assertSee('https://example.com/poster.jpg');

        $this->get(route('marketplace.category', 'videos'))
            ->assertOk()
            ->assertSee('<video', false)
            ->assertSee('https://example.com/fire-demo.mp4')
            ->assertSee('Ver Video');
    }

    public function test_search_items_and_my_library_and_admin_render_media_previews(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create();
        $videosCat = Category::create(['name' => 'Videos', 'slug' => 'videos', 'icon' => 'video']);

        $product = Product::create([
            'user_id' => $admin->id,
            'category_id' => $videosCat->id,
            'title' => 'Transitions Pro',
            'slug' => 'transitions-pro',
            'price' => 25.00,
            'items_count' => 1,
            'type_label' => 'Video',
            'cover_image_path' => 'https://example.com/trans.jpg',
            'preview_file_path' => 'https://example.com/trans.mp4',
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Whip Pan Transition',
            'type_label' => 'MP4',
            'price' => 8.00,
            'file_path' => 'products/items/whip.zip',
            'file_name' => 'whip.zip',
            'preview_file_path' => 'https://example.com/whip.mp4',
            'order' => 1,
            'status' => 'published',
        ]);

        Purchase::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $admin->id,
            'product_id' => $product->id,
            'product_item_id' => $item->id,
            'price_paid' => 8.00,
            'discount_amount' => 0,
            'platform_fee' => 0.80,
            'seller_earnings' => 7.20,
            'status' => 'completed',
        ]);

        $this->get(route('search.index', ['q' => 'Whip', 'type' => 'items']))
            ->assertOk()
            ->assertSee('https://example.com/whip.mp4')
            ->assertSee('openMediaPreview')
            ->assertDontSee('@click="playAudio(', false);

        $this->actingAs($buyer)
            ->get(route('library.index'))
            ->assertOk()
            ->assertSee('openMediaPreview');

        $this->actingAs($admin)
            ->get(route('admin.libraries.show', $product))
            ->assertOk()
            ->assertSee('Vista Previa Multimedia')
            ->assertSee('https://example.com/trans.mp4')
            ->assertSee('https://example.com/whip.mp4');
    }

    public function test_creator_and_admin_can_upload_video_and_image_previews(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Videos', 'slug' => 'videos', 'icon' => 'video']);

        $response = $this->actingAs($admin)->post(route('admin.libraries.store'), [
            'user_id' => $admin->id,
            'status' => 'published',
            'title' => 'Admin Video Pack',
            'category_id' => $category->id,
            'type_label' => 'Video',
            'price' => 29.00,
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 800, 800),
            'preview_file' => UploadedFile::fake()->create('demo.mp4', 500, 'video/mp4'),
            'items' => [
                [
                    'title' => 'Overlay Clip 01',
                    'type_label' => 'MP4',
                    'price' => 9.00,
                    'file' => UploadedFile::fake()->create('clip.zip', 1000, 'application/zip'),
                    'preview_file' => UploadedFile::fake()->image('thumb.png', 400, 400),
                ],
            ],
        ]);

        $response->assertRedirect();

        $product = Product::where('title', 'Admin Video Pack')->firstOrFail();
        $this->assertSame('video', $product->preview_type);
        $this->assertNotNull($product->preview_file_path);

        $item = $product->items()->firstOrFail();
        $this->assertSame('image', $item->preview_type);
        $this->assertNotNull($item->preview_file_path);
    }
}
