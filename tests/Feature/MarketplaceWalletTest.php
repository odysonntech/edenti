<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_deposit_and_buy_resource_with_wallet_credit(): void
    {
        // 1. Crear vendedor y producto
        $seller = User::factory()->create(['name' => 'Seller Studio']);
        $cat = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Sample Drum Pack',
            'slug' => 'sample-drum-pack',
            'price' => 20.00,
            'items_count' => 100,
            'type_label' => 'Sound',
            'download_file_path' => 'products/sample.zip',
            'status' => 'published',
        ]);

        // 2. Crear comprador
        $buyer = User::factory()->create(['name' => 'Buyer Joe']);
        $this->actingAs($buyer);

        // 3. Simular recarga de $50 a la wallet
        $response = $this->post(route('wallet.deposit.simulate'), ['amount' => 50.00]);
        $response->assertSessionHasNoErrors();
        $this->assertEquals(50.00, $buyer->getWallet()->balance);

        // 4. Comprar el producto de $20
        $buyResponse = $this->post(route('purchase.buy', $product));
        $buyResponse->assertRedirect(route('library.index'));

        // 5. Verificar saldos y posesión
        // Comprador debe tener 50 - 20 = $30
        $this->assertEquals(30.00, $buyer->fresh()->getWallet()->balance);
        $this->assertTrue($buyer->hasPurchased($product->id));

        // Vendedor debe recibir 20 - 10% (comisión $2) = $18 en ganancias de creador (separado de créditos)
        $this->assertEquals(18.00, $seller->fresh()->getWallet()->earnings_balance);
        $this->assertEquals(0.00, $seller->fresh()->getWallet()->balance);
    }

    public function test_creator_can_convert_earnings_to_shopping_credits(): void
    {
        $creator = User::factory()->create();
        $wallet = $creator->getWallet();
        $wallet->earnings_balance = 50.00;
        $wallet->balance = 10.00;
        $wallet->save();

        // Transferir $20 de ganancias a créditos
        $response = $this->actingAs($creator)->post(route('creator.convert-earnings'), [
            'amount' => 20.00,
        ]);

        $response->assertSessionHas('status');

        $freshWallet = $creator->fresh()->getWallet();
        $this->assertEquals(30.00, (float) $freshWallet->earnings_balance);
        $this->assertEquals(30.00, (float) $freshWallet->balance);

        // Intentar transferir más de lo disponible debe fallar
        $failResponse = $this->actingAs($creator)->post(route('creator.convert-earnings'), [
            'amount' => 100.00,
        ]);
        $failResponse->assertSessionHasErrors(['amount']);
    }
}
