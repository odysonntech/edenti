<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PlatformCommissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('platform_setting:'.PlatformSetting::COMMISSION_PERCENT_KEY);
    }

    public function test_default_platform_commission_is_ten_percent(): void
    {
        $this->assertSame(10.0, PlatformSetting::commissionPercent());
        $this->assertSame(0.10, PlatformSetting::commissionRate());
        $this->assertSame(90.0, PlatformSetting::creatorSharePercent());
        $this->assertSame('10', PlatformSetting::formattedCommissionPercent());
    }

    public function test_admin_can_update_commission_percentage_and_see_it_reflected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.settings.commission.update'), [
            'commission_percent' => 17.5,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assertSame(17.5, PlatformSetting::commissionPercent());
        $this->assertSame(0.175, PlatformSetting::commissionRate());
        $this->assertSame('17.5', PlatformSetting::formattedCommissionPercent());
        $this->assertSame('82.5', PlatformSetting::formattedCreatorSharePercent());

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('17.5% de cada venta')
            ->assertSee('82.5% repartido a los autores')
            ->assertSee('Cambiar %');

        $this->actingAs($admin)
            ->get(route('creator.sales'))
            ->assertOk()
            ->assertSee('Neto tras fee del 17.5%');
    }

    public function test_non_admin_cannot_update_commission_percentage(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->put(route('admin.settings.commission.update'), [
                'commission_percent' => 25,
            ])
            ->assertForbidden();

        $this->assertSame(10.0, PlatformSetting::commissionPercent());
    }

    public function test_commission_percentage_validation_rejects_out_of_range_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.settings.commission.update'), ['commission_percent' => -5])
            ->assertSessionHasErrors('commission_percent');

        $this->actingAs($admin)
            ->put(route('admin.settings.commission.update'), ['commission_percent' => 105])
            ->assertSessionHasErrors('commission_percent');

        $this->assertSame(10.0, PlatformSetting::commissionPercent());
    }

    public function test_library_and_item_purchases_use_configured_commission_percentage(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(200.00, 'deposit', 'Saldo inicial');

        $category = Category::create(['name' => 'Sounds', 'slug' => 'sounds', 'icon' => 'music']);

        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Commission Pack',
            'slug' => 'commission-pack',
            'price' => 100.00,
            'items_count' => 1,
            'type_label' => 'Sound',
            'status' => 'published',
        ]);

        $item = ProductItem::create([
            'product_id' => $product->id,
            'title' => 'Single Sample',
            'type_label' => 'WAV',
            'price' => 40.00,
            'file_path' => 'products/items/sample.wav',
            'file_name' => 'sample.wav',
            'order' => 1,
            'status' => 'published',
        ]);

        // Cambiar la comisión a 15% desde el panel admin
        $this->actingAs($admin)->put(route('admin.settings.commission.update'), [
            'commission_percent' => 15,
        ])->assertRedirect();

        // 1. Compra de ítem individual ($40 -> 15% = $6.00 fee, $34.00 creador)
        $this->actingAs($buyer)->post(route('purchase.buy-item', $item))->assertRedirect();

        $itemPurchase = Purchase::where('product_item_id', $item->id)->firstOrFail();
        $this->assertEquals(6.00, (float) $itemPurchase->platform_fee);
        $this->assertEquals(34.00, (float) $itemPurchase->seller_earnings);

        // 2. Cambiar la comisión a 20% y comprar la librería completa ($100 -> $20.00 fee, $80.00 creador)
        $this->actingAs($admin)->put(route('admin.settings.commission.update'), [
            'commission_percent' => 20,
        ])->assertRedirect();

        $this->actingAs($buyer)->post(route('purchase.buy', $product))->assertRedirect();

        $productPurchase = Purchase::where('product_id', $product->id)->whereNull('product_item_id')->firstOrFail();
        $this->assertEquals(20.00, (float) $productPurchase->platform_fee);
        $this->assertEquals(80.00, (float) $productPurchase->seller_earnings);

        // La compra anterior conserva intacta su comisión histórica de 15%
        $this->assertEquals(6.00, (float) $itemPurchase->fresh()->platform_fee);
        $this->assertEquals(114.00, (float) $seller->getWallet()->fresh()->earnings_balance);
    }
}
