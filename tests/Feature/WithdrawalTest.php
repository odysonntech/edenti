<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('platform_setting:'.PlatformSetting::MIN_WITHDRAWAL_KEY);
    }

    public function test_default_minimum_withdrawal_is_twenty_dollars(): void
    {
        $this->assertSame(20.0, PlatformSetting::minWithdrawalAmount());
        $this->assertSame('20.00', PlatformSetting::formattedMinWithdrawalAmount());
    }

    public function test_admin_can_configure_minimum_withdrawal_and_non_admin_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->put(route('admin.settings.min-withdrawal.update'), ['min_withdrawal_amount' => 50])
            ->assertForbidden();

        $this->assertSame(20.0, PlatformSetting::minWithdrawalAmount());

        $this->actingAs($admin)
            ->put(route('admin.settings.min-withdrawal.update'), ['min_withdrawal_amount' => -10])
            ->assertSessionHasErrors('min_withdrawal_amount');

        $this->actingAs($admin)
            ->put(route('admin.settings.min-withdrawal.update'), ['min_withdrawal_amount' => 35.50])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(35.5, PlatformSetting::minWithdrawalAmount());

        $this->actingAs($admin)
            ->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('$35.50');

        $this->actingAs($user)
            ->get(route('creator.withdrawals.index'))
            ->assertOk()
            ->assertSee('$35.50');
    }

    public function test_creator_cannot_withdraw_below_admin_minimum_or_above_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $creator->getWallet()->creditEarnings(80.00, 'sale_earnings', 'Ventas iniciales');

        // Admin fija mínimo en $50
        $this->actingAs($admin)
            ->put(route('admin.settings.min-withdrawal.update'), ['min_withdrawal_amount' => 50])
            ->assertRedirect();

        // Intentar retirar $30 (menor al mínimo de $50) debe fallar
        $this->actingAs($creator)
            ->post(route('creator.withdrawals.store'), [
                'amount' => 30.00,
                'method' => 'paypal',
                'payout_destination' => 'creator@paypal.com',
            ])
            ->assertSessionHasErrors('amount');

        // Intentar retirar $100 (mayor al saldo de $80) debe fallar
        $this->actingAs($creator)
            ->post(route('creator.withdrawals.store'), [
                'amount' => 100.00,
                'method' => 'paypal',
                'payout_destination' => 'creator@paypal.com',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertEquals(80.00, (float) $creator->getWallet()->fresh()->earnings_balance);
        $this->assertSame(0, WithdrawalRequest::count());

        // Admin baja el mínimo a $15 -> ahora retirar $25 sí funciona
        $this->actingAs($admin)
            ->put(route('admin.settings.min-withdrawal.update'), ['min_withdrawal_amount' => 15])
            ->assertRedirect();

        $this->actingAs($creator)
            ->post(route('creator.withdrawals.store'), [
                'amount' => 25.00,
                'method' => 'paypal',
                'payout_destination' => 'creator@paypal.com',
            ])
            ->assertRedirect(route('creator.withdrawals.index'))
            ->assertSessionHas('status');

        $this->assertEquals(55.00, (float) $creator->getWallet()->fresh()->earnings_balance);
        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $creator->id,
            'amount' => 25.00,
            'method' => 'paypal',
            'payout_destination' => 'creator@paypal.com',
            'status' => 'pending',
        ]);
    }

    public function test_creator_can_cancel_pending_withdrawal_and_receive_refund(): void
    {
        $creator = User::factory()->create();
        $otherUser = User::factory()->create();
        $creator->getWallet()->creditEarnings(60.00, 'sale_earnings', 'Ventas');

        $this->actingAs($creator)
            ->post(route('creator.withdrawals.store'), [
                'amount' => 40.00,
                'method' => 'bank_transfer',
                'payout_destination' => 'Banco Demo ES00-1234',
            ])
            ->assertRedirect();

        $withdrawal = WithdrawalRequest::firstOrFail();
        $this->assertEquals(20.00, (float) $creator->getWallet()->fresh()->earnings_balance);

        // Otro usuario no puede cancelarlo
        $this->actingAs($otherUser)
            ->post(route('creator.withdrawals.cancel', $withdrawal))
            ->assertForbidden();

        // El propietario lo cancela y recupera sus $40
        $this->actingAs($creator)
            ->post(route('creator.withdrawals.cancel', $withdrawal))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $withdrawal->fresh()->status);
        $this->assertEquals(60.00, (float) $creator->getWallet()->fresh()->earnings_balance);
    }

    public function test_admin_can_approve_and_reject_withdrawals_without_double_refund(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $creator->getWallet()->creditEarnings(100.00, 'sale_earnings', 'Ventas');

        // Solicitud 1: será aprobada ($30)
        $this->actingAs($creator)->post(route('creator.withdrawals.store'), [
            'amount' => 30.00,
            'method' => 'paypal',
            'payout_destination' => 'creator@paypal.com',
        ]);

        // Solicitud 2: será rechazada ($40)
        $this->actingAs($creator)->post(route('creator.withdrawals.store'), [
            'amount' => 40.00,
            'method' => 'bank_transfer',
            'payout_destination' => 'Cuenta incompleta',
        ]);

        $this->assertEquals(30.00, (float) $creator->getWallet()->fresh()->earnings_balance);

        $withdrawals = WithdrawalRequest::orderBy('id')->get();
        $first = $withdrawals[0];
        $second = $withdrawals[1];

        // Aprobar solicitud 1 en modo manual
        $this->actingAs($admin)
            ->post(route('admin.withdrawals.approve', $first), [
                'payout_mode' => 'manual',
                'admin_notes' => 'TX-PAYPAL-9988',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('approved', $first->fresh()->status);
        $this->assertSame('TX-PAYPAL-9988', $first->fresh()->admin_notes);
        $this->assertNull($first->fresh()->payout_batch_id);
        $this->assertEquals(30.00, (float) $creator->getWallet()->fresh()->earnings_balance);

        // Rechazar solicitud 2 -> debe devolver $40 al creador (30 + 40 = 70)
        $this->actingAs($admin)
            ->post(route('admin.withdrawals.reject', $second), [
                'admin_notes' => 'Falta código IBAN/SWIFT',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('rejected', $second->fresh()->status);
        $this->assertEquals(70.00, (float) $creator->getWallet()->fresh()->earnings_balance);

        // Intentar rechazar nuevamente no debe duplicar el reembolso
        $this->actingAs($admin)
            ->post(route('admin.withdrawals.reject', $second), [
                'admin_notes' => 'Intento duplicado',
            ])
            ->assertSessionHasErrors('error');

        $this->assertEquals(70.00, (float) $creator->getWallet()->fresh()->earnings_balance);
    }

    public function test_admin_approving_paypal_withdrawal_sends_automatic_paypal_payout(): void
    {
        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'test-client-id',
            'services.paypal.secret' => 'test-secret',
            'services.paypal.currency' => 'USD',
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://api-m.sandbox.paypal.com/v1/payments/payouts' => Http::response([
                'batch_header' => [
                    'payout_batch_id' => 'BATCH-PAYPAL-12345',
                    'batch_status' => 'PENDING',
                ],
            ], 201),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $creator->getWallet()->creditEarnings(50.00, 'sale_earnings', 'Ventas');

        $this->actingAs($creator)->post(route('creator.withdrawals.store'), [
            'amount' => 35.00,
            'method' => 'paypal',
            'payout_destination' => 'creator-payout@example.com',
        ])->assertRedirect();

        $withdrawal = WithdrawalRequest::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.withdrawals.approve', $withdrawal), [
                'payout_mode' => 'paypal_api',
                'admin_notes' => 'Pago mensual',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $withdrawal->refresh();
        $this->assertSame('approved', $withdrawal->status);
        $this->assertSame('BATCH-PAYPAL-12345', $withdrawal->payout_batch_id);
        $this->assertSame('PENDING', $withdrawal->payout_status);
        $this->assertEquals(15.00, (float) $creator->getWallet()->fresh()->earnings_balance);

        Http::assertSent(function ($request) use ($withdrawal) {
            return $request->url() === 'https://api-m.sandbox.paypal.com/v1/payments/payouts'
                && $request['sender_batch_header']['sender_batch_id'] === $withdrawal->reference_id
                && $request['items'][0]['receiver'] === 'creator-payout@example.com'
                && $request['items'][0]['amount']['value'] === '35.00'
                && $request['items'][0]['amount']['currency'] === 'USD';
        });
    }

    public function test_failed_paypal_payout_reverts_withdrawal_back_to_pending(): void
    {
        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'test-client-id',
            'services.paypal.secret' => 'test-secret',
            'services.paypal.currency' => 'USD',
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://api-m.sandbox.paypal.com/v1/payments/payouts' => Http::response([
                'name' => 'INSUFFICIENT_FUNDS',
                'message' => 'Sender does not have sufficient funds.',
            ], 422),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $creator->getWallet()->creditEarnings(50.00, 'sale_earnings', 'Ventas');

        $this->actingAs($creator)->post(route('creator.withdrawals.store'), [
            'amount' => 30.00,
            'method' => 'paypal',
            'payout_destination' => 'creator-payout@example.com',
        ])->assertRedirect();

        $withdrawal = WithdrawalRequest::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.withdrawals.approve', $withdrawal), [
                'payout_mode' => 'paypal_api',
            ])
            ->assertSessionHasErrors('error');

        $withdrawal->refresh();
        $this->assertSame('pending', $withdrawal->status);
        $this->assertNull($withdrawal->payout_batch_id);
        $this->assertEquals(20.00, (float) $creator->getWallet()->fresh()->earnings_balance);
    }

    public function test_admin_can_sync_paypal_payout_status(): void
    {
        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'test-client-id',
            'services.paypal.secret' => 'test-secret',
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://api-m.sandbox.paypal.com/v1/payments/payouts/BATCH-SYNC-99' => Http::response([
                'batch_header' => [
                    'payout_batch_id' => 'BATCH-SYNC-99',
                    'batch_status' => 'SUCCESS',
                ],
                'items' => [
                    [
                        'transaction_status' => 'SUCCESS',
                        'transaction_id' => 'TXN-887766',
                    ],
                ],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();
        $wallet = $creator->getWallet();

        $withdrawal = WithdrawalRequest::create([
            'user_id' => $creator->id,
            'wallet_id' => $wallet->id,
            'amount' => 25.00,
            'method' => 'paypal',
            'payout_destination' => 'creator@paypal.com',
            'status' => 'approved',
            'reference_id' => 'WD-SYNC999999',
            'payout_batch_id' => 'BATCH-SYNC-99',
            'payout_status' => 'PENDING',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.withdrawals.sync-paypal', $withdrawal))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('SUCCESS', $withdrawal->fresh()->payout_status);
    }
}
