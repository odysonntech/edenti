<?php

namespace Tests\Feature;

use App\Models\BugReport;
use App\Models\Category;
use App\Models\CopyrightClaim;
use App\Models\News;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndBugFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_verification_admin_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $target = User::factory()->create(['role' => 'user', 'is_verified' => false]);

        $verification = VerificationRequest::create([
            'user_id' => $target->id,
            'full_name' => 'Target Creator',
            'category' => 'designer',
            'document_path' => 'verification_documents/secret.pdf',
            'reason' => 'Solicitud de verificación oficial.',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('admin.verifications.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.verifications.show', $verification))->assertForbidden();
        $this->actingAs($user)->get(route('admin.verifications.document', $verification))->assertForbidden();
        $this->actingAs($user)->post(route('admin.verifications.approve', $verification))->assertForbidden();
        $this->actingAs($user)->post(route('admin.verifications.reject', $verification), ['admin_notes' => 'Nope'])->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.grant-verify', $target))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.revoke-verify', $target))->assertForbidden();

        $this->assertFalse($target->fresh()->isVerified());
        $this->assertEquals('pending', $verification->fresh()->status);
    }

    public function test_simulate_deposit_is_blocked_in_production_environment(): void
    {
        $user = User::factory()->create();

        $this->app->detectEnvironment(fn () => 'production');

        $response = $this->actingAs($user)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post(route('wallet.deposit.simulate'), [
                '_token' => 'test-csrf-token',
                'amount' => 100,
            ]);

        $response->assertForbidden();
        $this->assertEquals(0.00, (float) $user->fresh()->getWallet()->balance);
    }

    public function test_paypal_capture_verifies_order_with_paypal_and_ignores_client_amount(): void
    {
        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'test-client-id',
            'services.paypal.secret' => 'test-secret',
            'services.paypal.currency' => 'USD',
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORDER-REAL-123' => Http::response([
                'id' => 'ORDER-REAL-123',
                'status' => 'COMPLETED',
                'purchase_units' => [
                    [
                        'payments' => [
                            'captures' => [
                                [
                                    'id' => 'CAP-999',
                                    'status' => 'COMPLETED',
                                    'amount' => ['value' => '25.00', 'currency_code' => 'USD'],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/FAKE-ORDER' => Http::response(['name' => 'RESOURCE_NOT_FOUND'], 404),
        ]);

        $user = User::factory()->create();

        // Orden falsa debe ser rechazada
        $this->actingAs($user)
            ->postJson(route('wallet.paypal.capture'), ['order_id' => 'FAKE-ORDER', 'amount' => 9999])
            ->assertStatus(422);

        $this->assertEquals(0.00, (float) $user->fresh()->getWallet()->balance);

        // Orden real acredita únicamente el monto verificado por PayPal ($25), ignorando el manipulado ($9999)
        $this->actingAs($user)
            ->postJson(route('wallet.paypal.capture'), ['order_id' => 'ORDER-REAL-123', 'amount' => 9999])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertEquals(25.00, (float) $user->fresh()->getWallet()->balance);

        // Idempotencia: repetir la misma orden no vuelve a acreditar
        $this->actingAs($user)
            ->postJson(route('wallet.paypal.capture'), ['order_id' => 'ORDER-REAL-123'])
            ->assertOk();

        $this->assertEquals(25.00, (float) $user->fresh()->getWallet()->balance);
    }

    public function test_paypal_webhook_rejects_unsigned_requests_and_credits_verified_captures_only(): void
    {
        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'test-client-id',
            'services.paypal.secret' => 'test-secret',
            'services.paypal.webhook_id' => 'WH-TEST-123',
            'services.paypal.currency' => 'USD',
        ]);

        $user = User::factory()->create();

        // Sin cabeceras de firma -> 403
        $this->postJson(route('paypal.webhook'), [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP-FAKE',
                'amount' => ['value' => '500.00', 'currency_code' => 'USD'],
                'custom_id' => (string) $user->id,
            ],
        ])->assertForbidden();

        $this->assertEquals(0.00, (float) $user->fresh()->getWallet()->balance);

        // Con firma verificada por PayPal
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'fake-token'], 200),
            'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
        ]);

        $headers = [
            'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
            'PAYPAL-CERT-URL' => 'https://api.sandbox.paypal.com/cert.pem',
            'PAYPAL-TRANSMISSION-ID' => 'trans-1',
            'PAYPAL-TRANSMISSION-SIG' => 'sig-1',
            'PAYPAL-TRANSMISSION-TIME' => now()->toIso8601String(),
        ];

        // CHECKOUT.ORDER.APPROVED no debe acreditar fondos
        $this->withHeaders($headers)->postJson(route('paypal.webhook'), [
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => [
                'id' => 'ORDER-777',
                'amount' => ['value' => '40.00', 'currency_code' => 'USD'],
                'custom_id' => (string) $user->id,
            ],
        ])->assertOk();

        $this->assertEquals(0.00, (float) $user->fresh()->getWallet()->balance);

        // PAYMENT.CAPTURE.COMPLETED sí acredita idempotentemente
        $payload = [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP-777',
                'amount' => ['value' => '40.00', 'currency_code' => 'USD'],
                'custom_id' => (string) $user->id,
                'supplementary_data' => [
                    'related_ids' => ['order_id' => 'ORDER-777'],
                ],
            ],
        ];

        $this->withHeaders($headers)->postJson(route('paypal.webhook'), $payload)->assertOk();
        $this->withHeaders($headers)->postJson(route('paypal.webhook'), $payload)->assertOk();

        $this->assertEquals(40.00, (float) $user->fresh()->getWallet()->balance);
    }

    public function test_confidential_files_are_stored_privately_and_protected_by_authorization(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create(['username' => 'creator_priv']);
        $intruder = User::factory()->create(['username' => 'intruder_priv']);

        // 1. Documento de verificación
        $this->actingAs($creator)->post(route('user.verification.request'), [
            'full_name' => 'Private Creator',
            'category' => 'designer',
            'document' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
            'reason' => 'Verificación oficial de mi marca de recursos digitales.',
        ])->assertRedirect();

        $verification = VerificationRequest::firstOrFail();
        Storage::disk('local')->assertExists($verification->document_path);

        $this->actingAs($intruder)->get(route('admin.verifications.document', $verification))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.verifications.document', $verification))->assertOk();

        /* Deshabilitado temporalmente: módulo de reclamaciones y apelaciones comentado
        // 2. Evidencia de apelación DMCA
        $cat = Category::create(['name' => 'Audio', 'slug' => 'audio-priv']);
        $product = Product::create([
            'user_id' => $creator->id,
            'category_id' => $cat->id,
            'title' => 'Private Pack',
            'slug' => 'private-pack',
            'price' => 15.00,
            'status' => 'published',
        ]);

        $claim = CopyrightClaim::create([
            'product_id' => $product->id,
            'claimant_name' => 'Rights Owner',
            'claimant_email' => 'rights@example.com',
            'claimant_type' => 'owner',
            'original_work_title' => 'Original Track',
            'original_work_url' => 'https://example.com/track',
            'infringement_type' => 'audio_theft',
            'description' => 'Descripción detallada de prueba de infracción.',
            'signature' => 'Rights Owner',
            'good_faith_confirmed' => true,
            'status' => 'pending',
        ]);

        $this->actingAs($creator)->post(route('creator.claims.appeal', $claim), [
            'counter_claim_text' => 'Adjunto mi licencia comercial válida que autoriza la distribución.',
            'appeal_evidence' => UploadedFile::fake()->create('license.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $claim->refresh();
        Storage::disk('local')->assertExists($claim->counter_claim_evidence_path);

        $this->actingAs($intruder)->get(route('copyright.evidence', [$claim, 'appeal']))->assertForbidden();
        $this->actingAs($creator)->get(route('copyright.evidence', [$claim, 'appeal']))->assertOk();
        $this->actingAs($admin)->get(route('copyright.evidence', [$claim, 'appeal']))->assertOk();
        */

        // 3. Captura de bug report
        $reportPath = UploadedFile::fake()->create('bug.png', 100, 'image/png')->store('bug-reports', 'local');
        $report = BugReport::create([
            'title' => 'Bug privado',
            'category' => 'ui',
            'severity' => 'low',
            'description' => 'Detalle del bug',
            'screenshot_path' => $reportPath,
            'status' => 'open',
        ]);

        $this->actingAs($intruder)->get(route('admin.bug-reports.screenshot', $report))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bug-reports.screenshot', $report))->assertOk();
    }

    public function test_published_libraries_appear_on_user_public_profile(): void
    {
        $creator = User::factory()->create(['username' => 'published_creator']);
        $cat = Category::create(['name' => 'Sounds', 'slug' => 'sounds-pub']);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $cat->id,
            'title' => 'Published Drum Library',
            'slug' => 'published-drum-library',
            'price' => 29.00,
            'status' => 'published',
        ]);

        $response = $this->get('/@published_creator');
        $response->assertOk();
        $response->assertSee('Published Drum Library');
    }

    public function test_hidden_products_and_items_cannot_be_purchased_and_blocked_products_cannot_be_downloaded(): void
    {
        Storage::fake('local');

        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $buyer->getWallet()->credit(100.00, 'deposit', 'Saldo');

        $cat = Category::create(['name' => 'Music', 'slug' => 'music-hidden']);

        $hiddenProduct = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Hidden Library',
            'slug' => 'hidden-library',
            'price' => 20.00,
            'status' => 'hidden',
        ]);

        $hiddenItem = ProductItem::create([
            'product_id' => $hiddenProduct->id,
            'title' => 'Hidden Item',
            'type_label' => 'WAV',
            'price' => 5.00,
            'file_path' => 'products/items/hidden.wav',
            'status' => 'published',
        ]);

        $this->actingAs($buyer)->post(route('purchase.buy', $hiddenProduct))->assertSessionHasErrors('error');
        $this->actingAs($buyer)->post(route('purchase.buy-item', $hiddenItem))->assertSessionHasErrors('error');
        $this->assertEquals(100.00, (float) $buyer->fresh()->getWallet()->balance);

        // Bloqueado no debe descargarse aunque el usuario lo haya comprado previamente
        Storage::disk('local')->put('products/blocked.zip', 'zip content');
        $blockedProduct = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Blocked Library',
            'slug' => 'blocked-library',
            'price' => 10.00,
            'download_file_path' => 'products/blocked.zip',
            'disk' => 'local',
            'status' => 'published',
        ]);

        $this->actingAs($buyer)->post(route('purchase.buy', $blockedProduct))->assertRedirect(route('library.index'));
        $blockedProduct->update(['status' => 'blocked']);

        $this->actingAs($buyer)->get(route('purchase.download', $blockedProduct))->assertForbidden();
    }

    public function test_search_infinite_scroll_preserves_query_string_and_page_size(): void
    {
        $creator = User::factory()->create();
        $cat = Category::create(['name' => 'SFX', 'slug' => 'sfx-scroll']);

        for ($i = 1; $i <= 12; $i++) {
            Product::create([
                'user_id' => $creator->id,
                'category_id' => $cat->id,
                'title' => "Cinematic Whoosh {$i}",
                'slug' => "cinematic-whoosh-{$i}",
                'price' => 15.00,
                'status' => 'published',
            ]);
        }

        $res = $this->getJson('/search?q=Whoosh&type=all&category=sfx-scroll&page=1', [
            'X-Infinite-Scroll' => '1',
        ]);

        $res->assertOk();
        $res->assertJson([
            'has_more' => true,
            'current_page' => 1,
            'total' => 12,
        ]);

        $nextUrl = (string) $res->json('next_page_url');
        $this->assertStringContainsString('q=Whoosh', $nextUrl);
        $this->assertStringContainsString('category=sfx-scroll', $nextUrl);
    }

    public function test_news_content_sanitizes_dangerous_html(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $news = News::create([
            'user_id' => $admin->id,
            'title' => 'XSS Test News',
            'slug' => 'xss-test-news',
            'category' => 'General',
            'content' => '<p>Texto seguro</p><script>alert("xss")</script><img src="https://example.com/a.png" onerror="alert(1)"><a href="javascript:alert(1)">malo</a>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get(route('news.show', $news->slug));
        $response->assertOk();
        $response->assertSee('Texto seguro');
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertDontSee('onerror=', false);
        $response->assertDontSee('javascript:alert', false);
    }

    public function test_registration_generates_unique_username_automatically(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nuevo Creador',
            'email' => 'nuevocreador@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'nuevocreador@example.com')->firstOrFail();
        $this->assertSame('nuevocreador', $user->username);
    }

    public function test_marketplace_show_does_not_cause_n_plus_one_queries_for_items(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $cat = Category::create(['name' => 'Loops', 'slug' => 'loops-n1']);

        $product = Product::create([
            'user_id' => $seller->id,
            'category_id' => $cat->id,
            'title' => 'Big Loop Pack',
            'slug' => 'big-loop-pack',
            'price' => 40.00,
            'status' => 'published',
        ]);

        for ($i = 1; $i <= 25; $i++) {
            ProductItem::create([
                'product_id' => $product->id,
                'title' => "Loop {$i}",
                'type_label' => 'WAV',
                'price' => 2.00,
                'file_path' => "products/items/loop_{$i}.wav",
                'status' => 'published',
            ]);
        }

        $this->actingAs($buyer);
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get(route('marketplace.show', $product))->assertOk();

        $queriesCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Sin el N+1 de 25 ítems * 3 queries (=75+), la página completa ejecuta < 20 consultas
        $this->assertLessThan(20, $queriesCount);
    }
}
