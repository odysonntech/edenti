<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalMultiEntitySearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_page_loads_with_matching_results_across_entities(): void
    {
        $creator = User::factory()->create([
            'name' => 'John Synthesizer',
            'username' => 'johnsynth',
            'headline' => 'Audio Producer',
            'is_verified' => true,
        ]);

        $category = Category::create(['name' => 'Audio', 'slug' => 'audio']);
        $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => 'Synths', 'slug' => 'synths']);

        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'title' => 'Synth Wave Deluxe Pack',
            'slug' => 'synth-wave-deluxe-pack',
            'description' => 'Colección vintage de sintetizadores.',
            'price' => 30.00,
            'type_label' => 'Sounds',
            'status' => 'published',
        ]);

        ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Synth Lead 80s Solo',
            'type_label' => 'Lead',
            'price' => 5.00,
            'file_path' => 'items/lead.wav',
            'status' => 'published',
        ]);

        $response = $this->get('/search?q=Synth');

        $response->assertStatus(200);
        $response->assertSee('John Synthesizer');
        $response->assertSee('Synth Wave Deluxe Pack');
        $response->assertSee('Synth Lead 80s Solo');
    }

    public function test_search_filters_by_category_and_price_range(): void
    {
        $creator = User::factory()->create();
        $catAudio = Category::create(['name' => 'Audio', 'slug' => 'audio']);
        $catDesign = Category::create(['name' => 'Design', 'slug' => 'design']);

        // Producto caro en Audio
        Product::create([
            'user_id' => $creator->id,
            'category_id' => $catAudio->id,
            'title' => 'Expensive Audio Pack',
            'slug' => 'expensive-audio-pack',
            'description' => 'Test',
            'price' => 80.00,
            'status' => 'published',
        ]);

        // Producto accesible en Audio
        Product::create([
            'user_id' => $creator->id,
            'category_id' => $catAudio->id,
            'title' => 'Cheap Audio Pack',
            'slug' => 'cheap-audio-pack',
            'description' => 'Test',
            'price' => 15.00,
            'status' => 'published',
        ]);

        // Producto en Design
        Product::create([
            'user_id' => $creator->id,
            'category_id' => $catDesign->id,
            'title' => 'Design 3D Pack',
            'slug' => 'design-3d-pack',
            'description' => 'Test',
            'price' => 15.00,
            'status' => 'published',
        ]);

        // Filtrar por category=audio y price_range=under_20
        $response = $this->get('/search?category=audio&price_range=under_20');

        $response->assertStatus(200);
        $response->assertSee('Cheap Audio Pack');
        $response->assertDontSee('Expensive Audio Pack');
        $response->assertDontSee('Design 3D Pack');
    }

    public function test_search_filters_by_verified_creators_only(): void
    {
        $verifiedUser = User::factory()->create(['name' => 'Verified Creator', 'is_verified' => true]);
        $normalUser = User::factory()->create(['name' => 'Normal Creator', 'is_verified' => false]);

        $category = Category::create(['name' => 'General', 'slug' => 'general']);

        Product::create([
            'user_id' => $verifiedUser->id,
            'category_id' => $category->id,
            'title' => 'Verified Library Pack',
            'slug' => 'verified-library-pack',
            'description' => 'Test',
            'price' => 20.00,
            'status' => 'published',
        ]);

        Product::create([
            'user_id' => $normalUser->id,
            'category_id' => $category->id,
            'title' => 'Unverified Library Pack',
            'slug' => 'unverified-library-pack',
            'description' => 'Test',
            'price' => 20.00,
            'status' => 'published',
        ]);

        $response = $this->get('/search?verified_only=1');

        $response->assertStatus(200);
        $response->assertSee('Verified Library Pack');
        $response->assertDontSee('Unverified Library Pack');
    }

    public function test_search_infinite_scroll_returns_json_with_html_for_libraries_and_items(): void
    {
        $creator = User::factory()->create();
        $category = Category::create(['name' => 'Sound FX', 'slug' => 'sound-fx']);

        for ($i = 1; $i <= 15; $i++) {
            Product::create([
                'user_id' => $creator->id,
                'category_id' => $category->id,
                'title' => "Sound Library {$i}",
                'slug' => "sound-library-{$i}",
                'description' => 'Test desc',
                'price' => 10.00,
                'status' => 'published',
            ]);
        }

        $response = $this->getJson('/search?type=libraries&page=1', [
            'X-Infinite-Scroll' => '1',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'html',
            'has_more',
            'next_page_url',
            'current_page',
            'total',
        ]);
        $response->assertJson([
            'has_more' => true,
            'current_page' => 1,
            'total' => 15,
        ]);
        $response->assertSee('Sound Library 1');
    }
}
