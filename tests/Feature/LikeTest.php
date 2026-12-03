<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\LikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        LikeService::clearCache();
    }

    public function test_authenticated_user_can_toggle_like_on_library(): void
    {
        $creator = User::factory()->create();
        $fan = User::factory()->create();
        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Analog Synth Pack',
            'slug' => 'analog-synth-pack',
            'price' => 25.00,
            'status' => 'published',
        ]);

        // Dar me gusta vía JSON
        $this->actingAs($fan)
            ->postJson(route('products.like', $product))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'liked' => true,
                'likes_count' => 1,
            ]);

        $this->assertEquals(1, $product->fresh()->likes_count);
        $this->assertDatabaseHas('likes', [
            'user_id' => $fan->id,
            'likeable_type' => Product::class,
            'likeable_id' => $product->id,
        ]);

        // Quitar me gusta vía JSON
        $this->actingAs($fan)
            ->postJson(route('products.like', $product))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'liked' => false,
                'likes_count' => 0,
            ]);

        $this->assertEquals(0, $product->fresh()->likes_count);
        $this->assertDatabaseMissing('likes', [
            'user_id' => $fan->id,
            'likeable_type' => Product::class,
            'likeable_id' => $product->id,
        ]);
    }

    public function test_authenticated_user_can_toggle_like_on_individual_item(): void
    {
        $creator = User::factory()->create();
        $fanA = User::factory()->create();
        $fanB = User::factory()->create();
        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Drum Stems',
            'slug' => 'drum-stems',
            'price' => 30.00,
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Punchy Kick 01',
            'type_label' => 'WAV',
            'price' => 5.00,
            'file_path' => 'products/items/kick.wav',
            'file_name' => 'kick.wav',
            'status' => 'published',
        ]);

        $this->actingAs($fanA)
            ->postJson(route('items.like', $item))
            ->assertOk()
            ->assertJson(['success' => true, 'liked' => true, 'likes_count' => 1]);

        $this->actingAs($fanB)
            ->postJson(route('items.like', $item))
            ->assertOk()
            ->assertJson(['success' => true, 'liked' => true, 'likes_count' => 2]);

        $this->assertEquals(2, $item->fresh()->likes_count);
        $this->assertTrue($item->isLikedBy($fanA));
        $this->assertTrue($item->isLikedBy($fanB));

        // Fan A quita su like
        $this->actingAs($fanA)
            ->postJson(route('items.like', $item))
            ->assertOk()
            ->assertJson(['success' => true, 'liked' => false, 'likes_count' => 1]);

        $this->assertEquals(1, $item->fresh()->likes_count);
        $this->assertFalse($item->isLikedBy($fanA));
        $this->assertTrue($item->isLikedBy($fanB));
    }

    public function test_guest_cannot_like_library_or_item(): void
    {
        $creator = User::factory()->create();
        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Guest Pack',
            'slug' => 'guest-pack',
            'price' => 15.00,
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Sample 01',
            'type_label' => 'WAV',
            'price' => 3.00,
            'file_path' => 'products/items/s.wav',
            'file_name' => 's.wav',
            'status' => 'published',
        ]);

        $this->postJson(route('products.like', $product))->assertUnauthorized();
        $this->postJson(route('items.like', $item))->assertUnauthorized();
    }

    public function test_blocked_library_or_item_cannot_be_liked_by_other_users(): void
    {
        $creator = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Blocked Pack',
            'slug' => 'blocked-pack',
            'price' => 20.00,
            'status' => 'blocked',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Blocked Item',
            'type_label' => 'WAV',
            'price' => 5.00,
            'file_path' => 'products/items/b.wav',
            'file_name' => 'b.wav',
            'status' => 'published',
        ]);

        $this->actingAs($other)->postJson(route('products.like', $product))->assertForbidden();
        $this->actingAs($other)->postJson(route('items.like', $item))->assertForbidden();
    }
}
