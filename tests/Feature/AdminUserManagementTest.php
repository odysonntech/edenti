<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_user_management(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $targetUser = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get(route('admin.users'));
        $response->assertStatus(403);

        $response = $this->actingAs($user)->get(route('admin.users.show', $targetUser));
        $response->assertStatus(403);

        $response = $this->actingAs($user)->get(route('admin.users.create'));
        $response->assertStatus(403);

        $response = $this->actingAs($user)->post(route('admin.users.store'), []);
        $response->assertStatus(403);
    }

    public function test_admin_can_view_create_user_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.users.create'));
        $response->assertStatus(200);
        $response->assertSee('Crear Nuevo Usuario');
        $response->assertSee('Registrar Usuario');
    }

    public function test_admin_can_store_new_user_with_balances(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Maria Gonzalez',
            'username' => 'mariag',
            'email' => 'maria@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role' => 'user',
            'bio' => 'Diseñadora UI/UX y creadora de recursos.',
            'initial_balance' => 80.00,
            'initial_earnings_balance' => 200.00,
            'email_verified' => '1',
        ]);

        $createdUser = User::where('email', 'maria@example.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals('Maria Gonzalez', $createdUser->name);
        $this->assertEquals('mariag', $createdUser->username);
        $this->assertEquals('user', $createdUser->role);
        $this->assertNotNull($createdUser->email_verified_at);
        $this->assertEquals(80.00, (float) $createdUser->getWallet()->balance);
        $this->assertEquals(200.00, (float) $createdUser->getWallet()->earnings_balance);

        $response->assertRedirect(route('admin.users.show', $createdUser));
    }

    public function test_admin_can_view_users_list_and_search(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $john = User::factory()->create(['name' => 'John Doe', 'username' => 'johndoe', 'email' => 'john@example.com']);
        $jane = User::factory()->create(['name' => 'Jane Smith', 'username' => 'janesmith', 'email' => 'jane@example.com']);

        $response = $this->actingAs($admin)->get(route('admin.users'));
        $response->assertStatus(200);
        $response->assertSee('John Doe');
        $response->assertSee('Jane Smith');

        // Búsqueda específica
        $searchResponse = $this->actingAs($admin)->get(route('admin.users', ['q' => 'johndoe']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('John Doe');
        $searchResponse->assertDontSee('Jane Smith');
    }

    public function test_admin_can_view_full_user_detail(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'name' => 'Carlos Creator',
            'username' => 'carloscreator',
            'email' => 'carlos@example.com',
        ]);
        $user->wallet()->update(['balance' => 150.00, 'earnings_balance' => 450.00]);

        $category = \App\Models\Category::create(['name' => 'Audio', 'slug' => 'audio']);
        $product = \App\Models\Product::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Sample Audio Library',
            'slug' => 'sample-audio-library',
            'price' => 30.00,
            'status' => 'published',
        ]);

        // Crear una reclamación de prueba para este usuario
        \App\Models\CopyrightClaim::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'claimant_name' => 'Carlos Creator',
            'claimant_email' => 'carlos@example.com',
            'claimant_type' => 'individual',
            'original_work_title' => 'Obra Original de Prueba',
            'original_work_url' => 'https://example.com/original-work',
            'infringement_type' => 'unauthorized_resale',
            'description' => 'Descripción de la infracción',
            'signature' => 'Carlos Creator',
            'good_faith_confirmed' => true,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.show', $user));

        $response->assertStatus(200);
        $response->assertSee('Carlos Creator');
        $response->assertSee('carloscreator');
        $response->assertSee('150.00');
        $response->assertSee('450.00');
        $response->assertSee('Modificar Datos de Usuario');
        $response->assertSee('Sample Audio Library');
    }

    public function test_admin_can_update_user_profile_and_balances(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'name' => 'Original Name',
            'username' => 'origuser',
            'email' => 'orig@example.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Updated Name',
            'username' => 'newusername',
            'email' => 'updated@example.com',
            'role' => 'admin',
            'bio' => 'New updated bio',
            'balance' => 250.00,
            'earnings_balance' => 75.00,
        ]);

        $response->assertRedirect();
        $user->refresh();

        $this->assertEquals('Updated Name', $user->name);
        $this->assertEquals('newusername', $user->username);
        $this->assertEquals('updated@example.com', $user->email);
        $this->assertEquals('admin', $user->role);
        $this->assertEquals('New updated bio', $user->bio);
        $this->assertEquals(250.00, (float) $user->getWallet()->balance);
        $this->assertEquals(75.00, (float) $user->getWallet()->earnings_balance);
    }

    public function test_admin_can_block_and_unblock_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        // Bloquear usuario
        $blockResponse = $this->actingAs($admin)->post(route('admin.users.toggle-block', $user), [
            'blocked_reason' => 'Violación de políticas de derechos de autor',
        ]);

        $blockResponse->assertRedirect();
        $user->refresh();

        $this->assertTrue($user->is_blocked);
        $this->assertEquals('Violación de políticas de derechos de autor', $user->blocked_reason);
        $this->assertNotNull($user->blocked_at);

        // Desbloquear usuario
        $unblockResponse = $this->actingAs($admin)->post(route('admin.users.toggle-block', $user));
        $unblockResponse->assertRedirect();
        $user->refresh();

        $this->assertFalse($user->is_blocked);
        $this->assertNull($user->blocked_reason);
        $this->assertNull($user->blocked_at);
    }

    public function test_blocked_user_cannot_login_and_is_kicked_out(): void
    {
        $user = User::factory()->create([
            'email' => 'blocked@example.com',
            'password' => bcrypt('password123'),
            'is_blocked' => true,
            'blocked_reason' => 'Cuenta suspendida por fraude',
        ]);

        // Intentar login
        $loginResponse = $this->post('/login', [
            'email' => 'blocked@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Si ya estuviese autenticado (por sesión previa), el middleware EnsureUserNotBlocked lo expulsa
        $this->actingAs($user);
        $response = $this->get(route('home'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_block_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.users.toggle-block', $admin), [
            'blocked_reason' => 'Auto-bloqueo no permitido',
        ]);

        $response->assertSessionHasErrors('error');
        $admin->refresh();
        $this->assertFalse($admin->is_blocked);
    }
}
