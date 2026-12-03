<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\DiscountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DiscountService::clearCache();
    }

    public function test_seller_can_create_toggle_and_delete_automatic_discount(): void
    {
        $seller = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Drum Kit Pro',
            'slug' => 'drum-kit-pro',
            'price' => 50.00,
            'items_count' => 10,
            'type_label' => 'Sound',
            'status' => 'published',
        ]);

        $this->actingAs($seller);

        $response = $this->post(route('seller.discounts.store'), [
            'name' => 'Oferta de Lanzamiento',
            'type' => 'percentage',
            'value' => 20,
            'product_id' => $product->id,
            'usage_limit' => 50,
            'usage_limit_per_user' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('discounts', [
            'user_id' => $seller->id,
            'name' => 'Oferta de Lanzamiento',
            'product_id' => $product->id,
            'value' => 20,
            'is_active' => true,
        ]);

        $discount = Discount::where('name', 'Oferta de Lanzamiento')->firstOrFail();

        $this->post(route('seller.discounts.toggle', $discount))->assertRedirect();
        $this->assertFalse($discount->fresh()->is_active);

        $this->delete(route('seller.discounts.destroy', $discount))->assertRedirect();
        $this->assertDatabaseMissing('discounts', ['id' => $discount->id]);
    }

    public function test_seller_cannot_create_discount_for_another_users_product(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherSeller = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Private Pack',
            'slug' => 'private-pack',
            'price' => 40.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'status' => 'published',
        ]);

        $this->actingAs($otherSeller)
            ->post(route('seller.discounts.store'), [
                'name' => 'Intento no autorizado',
                'type' => 'percentage',
                'value' => 50,
                'product_id' => $product->id,
            ])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_admin_can_create_global_automatic_discount(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $response = $this->post(route('admin.discounts.store'), [
            'name' => 'Black Friday Global',
            'type' => 'fixed',
            'value' => 10.00,
            'min_spend' => 20.00,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('discounts', [
            'user_id' => $admin->id,
            'name' => 'Black Friday Global',
            'type' => 'fixed',
            'value' => 10.00,
            'product_id' => null,
            'category_id' => null,
        ]);
    }

    public function test_purchase_automatically_applies_best_active_discount_without_coupon_code(): void
    {
        $seller = User::factory()->create(['role' => 'user']);
        $buyer = User::factory()->create(['role' => 'user']);
        $buyer->getWallet()->credit(100.00, 'deposit', 'Recarga inicial');

        $category = Category::create(['name' => 'Videos', 'slug' => 'videos']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Cinematic LUTs',
            'slug' => 'cinematic-luts',
            'price' => 100.00,
            'items_count' => 20,
            'type_label' => 'Video',
            'status' => 'published',
        ]);

        // Descuento menor (10%) y descuento mayor (30%): debe elegirse el mayor automáticamente
        Discount::create([
            'user_id' => $seller->id,
            'name' => 'Promo 10%',
            'type' => 'percentage',
            'value' => 10,
            'product_id' => $product->id,
            'is_active' => true,
        ]);

        $bestDiscount = Discount::create([
            'user_id' => $seller->id,
            'name' => 'Especial 30%',
            'type' => 'percentage',
            'value' => 30,
            'product_id' => $product->id,
            'is_active' => true,
        ]);

        $this->actingAs($buyer);

        // La página del producto muestra el descuento automático y ningún campo de cupón
        $this->get(route('marketplace.show', $product))
            ->assertOk()
            ->assertSee('Especial 30%')
            ->assertSee('70.00')
            ->assertDontSee('coupon_code')
            ->assertDontSee('cupón');

        // Comprar sin enviar ningún código
        $response = $this->post(route('purchase.buy', $product));
        $response->assertRedirect(route('library.index'));

        // Precio base: $100. Descuento 30% = $30. Total pagado: $70.
        $this->assertEquals(30.00, (float) $buyer->getWallet()->fresh()->balance);
        $this->assertEquals(63.00, (float) $seller->getWallet()->fresh()->earnings_balance);

        $this->assertDatabaseHas('purchases', [
            'buyer_id' => $buyer->id,
            'product_id' => $product->id,
            'discount_id' => $bestDiscount->id,
            'price_paid' => 70.00,
            'discount_amount' => 30.00,
            'platform_fee' => 7.00,
            'seller_earnings' => 63.00,
        ]);

        $this->assertEquals(1, $bestDiscount->fresh()->times_used);
        $this->assertDatabaseHas('discount_usages', [
            'discount_id' => $bestDiscount->id,
            'user_id' => $buyer->id,
            'discount_amount' => 30.00,
        ]);
    }

    public function test_individual_item_purchase_automatically_applies_item_discount(): void
    {
        $seller = User::factory()->create(['role' => 'user']);
        $buyer = User::factory()->create(['role' => 'user']);
        $buyer->getWallet()->credit(50.00, 'deposit', 'Saldo inicial');

        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Guitar Loops',
            'slug' => 'guitar-loops',
            'price' => 40.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Acoustic Riff 01',
            'type_label' => 'WAV',
            'price' => 20.00,
            'file_path' => 'products/items/riff.wav',
            'file_name' => 'riff.wav',
            'status' => 'published',
        ]);

        $discount = Discount::create([
            'user_id' => $seller->id,
            'name' => 'Rebaja en Riff 01',
            'type' => 'percentage',
            'value' => 25,
            'product_id' => $product->id,
            'product_item_id' => $item->id,
            'applies_to' => 'items_only',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('purchase.buy-item', $item))
            ->assertRedirect();

        // Precio ítem: $20. Descuento 25% = $5. Pagado: $15.
        $this->assertEquals(35.00, (float) $buyer->getWallet()->fresh()->balance);
        $this->assertEquals(13.50, (float) $seller->getWallet()->fresh()->earnings_balance);

        $this->assertDatabaseHas('purchases', [
            'buyer_id' => $buyer->id,
            'product_id' => $product->id,
            'product_item_id' => $item->id,
            'discount_id' => $discount->id,
            'price_paid' => 15.00,
            'discount_amount' => 5.00,
        ]);

        $this->assertEquals(1, $discount->fresh()->times_used);
    }

    public function test_discount_scope_and_schedule_rules_are_enforced(): void
    {
        $seller = User::factory()->create(['role' => 'user']);
        $buyer = User::factory()->create(['role' => 'user']);
        $buyer->getWallet()->credit(200.00, 'deposit', 'Saldo inicial');

        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Scope Pack',
            'slug' => 'scope-pack',
            'price' => 60.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Single Stem',
            'type_label' => 'WAV',
            'price' => 15.00,
            'file_path' => 'products/items/stem.wav',
            'file_name' => 'stem.wav',
            'status' => 'published',
        ]);

        // Descuento solo para librería completa: NO debe aplicarse al ítem individual
        Discount::create([
            'user_id' => $seller->id,
            'name' => 'Solo Pack',
            'type' => 'fixed',
            'value' => 10.00,
            'product_id' => $product->id,
            'applies_to' => 'library_only',
            'is_active' => true,
        ]);

        // Descuento expirado para el ítem: NO debe aplicarse
        Discount::create([
            'user_id' => $seller->id,
            'name' => 'Expirado',
            'type' => 'fixed',
            'value' => 5.00,
            'product_id' => $product->id,
            'applies_to' => 'items_only',
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $this->assertNull($item->getActiveDiscount($buyer));
        $this->assertNotNull($product->getActiveDiscount($buyer));
        $this->assertEquals(50.00, $product->getFinalPrice($buyer));

        // Comprar el ítem debe cobrar precio completo ($15)
        $this->actingAs($buyer)->post(route('purchase.buy-item', $item))->assertRedirect();
        $this->assertDatabaseHas('purchases', [
            'buyer_id' => $buyer->id,
            'product_item_id' => $item->id,
            'price_paid' => 15.00,
            'discount_amount' => 0.00,
            'discount_id' => null,
        ]);
    }
}
