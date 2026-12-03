<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_public_profile_can_be_viewed(): void
    {
        $user = User::factory()->create([
            'name' => 'Alexander Ross',
            'username' => 'alexross',
            'headline' => 'Motion Designer & 3D Artist',
            'bio' => 'Creando arte y animaciones para la comunidad.',
            'location' => 'Los Angeles, CA',
            'is_verified' => true,
        ]);

        $category = Category::create(['name' => 'Design', 'slug' => 'design']);
        $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => '3D Elements', 'slug' => '3d-elements']);

        Product::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'title' => 'Pack de Texturas 3D Vol. 1',
            'slug' => 'pack-de-texturas-3d-vol-1',
            'description' => 'Colección completa de texturas.',
            'price' => 35.00,
            'type_label' => '3D',
            'status' => 'active',
        ]);

        $response = $this->get('/@alexross');

        $response->assertStatus(200);
        $response->assertSee('Alexander Ross');
        $response->assertSee('Motion Designer & 3D Artist');
        $response->assertSee('Pack de Texturas 3D Vol. 1');
    }

    public function test_users_can_follow_and_unfollow_each_other(): void
    {
        $follower = User::factory()->create(['username' => 'follower_user']);
        $creator = User::factory()->create(['username' => 'creator_user']);

        // Seguir
        $response = $this->actingAs($follower)->postJson("/user/{$creator->id}/follow");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'following' => true,
            'followers_count' => 1,
        ]);

        $this->assertTrue($follower->isFollowing($creator));
        $this->assertEquals(1, $creator->followers()->count());

        // Dejar de seguir
        $responseUnfollow = $this->actingAs($follower)->postJson("/user/{$creator->id}/follow");

        $responseUnfollow->assertStatus(200);
        $responseUnfollow->assertJson([
            'success' => true,
            'following' => false,
            'followers_count' => 0,
        ]);

        $this->assertFalse($follower->fresh()->isFollowing($creator));
    }

    public function test_user_cannot_follow_themselves(): void
    {
        $user = User::factory()->create(['username' => 'myself']);

        $response = $this->actingAs($user)->postJson("/user/{$user->id}/follow");

        $response->assertStatus(422);
    }

    public function test_user_can_update_their_full_profile(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['username' => 'old_handle']);

        $response = $this->actingAs($user)->post('/profile/update-full', [
            'name' => 'Kelly Victor Updated',
            'username' => 'kellyvictor',
            'headline' => 'Lead UI/UX Designer',
            'bio' => 'Diseñador enfocado en soluciones limpias.',
            'location' => 'Madrid, España',
            'website' => 'https://kellyvictor.design',
            'instagram_handle' => '@kelly_ux',
            'twitter_handle' => '@kelly_ux',
            'avatar' => UploadedFile::fake()->create('avatar.png', 100, 'image/png'),
            'cover_photo' => UploadedFile::fake()->create('cover.png', 200, 'image/png'),
        ]);

        $response->assertRedirect('/@kellyvictor');

        $user->refresh();
        $this->assertEquals('Kelly Victor Updated', $user->name);
        $this->assertEquals('kellyvictor', $user->username);
        $this->assertEquals('Lead UI/UX Designer', $user->headline);
        $this->assertEquals('kelly_ux', $user->instagram_handle); // Limpia el @
        $this->assertNotNull($user->avatar);
        $this->assertNotNull($user->cover_photo);
    }

    public function test_user_can_submit_verification_request(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create(['username' => 'pro_creator']);

        $response = $this->actingAs($creator)->post('/profile/request-verification', [
            'full_name' => 'John Creative Doe',
            'category' => 'music_producer',
            'document' => UploadedFile::fake()->create('id_document.pdf', 300, 'application/pdf'),
            'website_or_social_links' => 'https://open.spotify.com/artist/12345',
            'reason' => 'Soy un productor con más de 10 años de experiencia y quiero asegurar la autenticidad de mis packs en edenti.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('verification_requests', [
            'user_id' => $creator->id,
            'full_name' => 'John Creative Doe',
            'category' => 'music_producer',
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_approve_verification_request_and_grant_badge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create(['is_verified' => false]);

        $request = VerificationRequest::create([
            'user_id' => $creator->id,
            'full_name' => 'Official Brand S.A.',
            'category' => 'company_brand',
            'reason' => 'Sello discográfico oficial.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post("/admin/verifications/{$request->id}/approve");

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $request->refresh();
        $creator->refresh();

        $this->assertEquals('approved', $request->status);
        $this->assertTrue($creator->isVerified());
        $this->assertNotNull($creator->verified_at);
    }

    public function test_admin_can_reject_verification_request_with_notes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $creator = User::factory()->create();

        $request = VerificationRequest::create([
            'user_id' => $creator->id,
            'full_name' => 'John Doe',
            'category' => 'other',
            'reason' => 'Quiero una insignia.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post("/admin/verifications/{$request->id}/reject", [
            'admin_notes' => 'El documento presentado no es legible y aún no cuentas con librerías publicadas.',
        ]);

        $response->assertRedirect();

        $request->refresh();
        $creator->refresh();

        $this->assertEquals('rejected', $request->status);
        $this->assertEquals('El documento presentado no es legible y aún no cuentas con librerías publicadas.', $request->admin_notes);
        $this->assertFalse($creator->isVerified());
    }

    public function test_infinite_scroll_endpoint_returns_json_with_html_cards(): void
    {
        $user = User::factory()->create(['username' => 'infinite_creator']);
        $category = Category::create(['name' => 'Audio', 'slug' => 'audio']);
        $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => 'Samples', 'slug' => 'samples']);

        // Crear 12 librerías
        for ($i = 1; $i <= 12; $i++) {
            Product::create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'subcategory_id' => $subcategory->id,
                'title' => "Sample Pack #{$i}",
                'slug' => "sample-pack-{$i}",
                'description' => "Descripción del pack {$i}",
                'price' => 15.00,
                'type_label' => 'Sounds',
                'status' => 'active',
            ]);
        }

        // Página 1 (9 items)
        $response = $this->getJson('/@infinite_creator?page=1', [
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
            'total' => 12,
        ]);

        // Página 2 (3 items restantes)
        $responsePage2 = $this->getJson('/@infinite_creator?page=2', [
            'X-Infinite-Scroll' => '1',
        ]);

        $responsePage2->assertStatus(200);
        $responsePage2->assertJson([
            'has_more' => false,
            'current_page' => 2,
        ]);
    }
}
