<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_translation_json_files_are_valid(): void
    {
        $en = json_decode((string) file_get_contents(base_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);
        $es = json_decode((string) file_get_contents(base_path('lang/es.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($en);
        $this->assertIsArray($es);
        $this->assertNotEmpty($en);
        $this->assertNotEmpty($es);
    }

    public function test_default_locale_renders_spanish_and_switching_to_english_works_across_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Por defecto en español
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Iniciar Sesión')
            ->assertSee('Registrarse')
            ->assertSee('lang="es"', false);

        // Cambiar a inglés
        $this->from(route('home'))
            ->get(route('locale.switch', 'en'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('locale', 'en')
            ->assertCookie(SetLocale::COOKIE_NAME, 'en');

        // Home en inglés
        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Log In')
            ->assertSee('Sign Up')
            ->assertSee('News');

        // Trends, Catalog, News y Login en inglés
        $this->withSession(['locale' => 'en'])
            ->get(route('marketplace.trends'))
            ->assertOk()
            ->assertSee('Trending on edenti')
            ->assertSee('Best Sellers');

        $this->withSession(['locale' => 'en'])
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Full Catalog')
            ->assertSee('Filter');

        $this->withSession(['locale' => 'en'])
            ->get(route('news.index'))
            ->assertOk()
            ->assertSee('edenti News &amp; Updates', false);

        $this->withSession(['locale' => 'en'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Email Address')
            ->assertSee('Sign In');

        // Creador y Admin en inglés
        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('creator.withdrawals.index'))
            ->assertOk()
            ->assertSee('Withdraw Money')
            ->assertSee('Request Funds Withdrawal');

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('edenti Performance &amp; Revenue', false)
            ->assertSee('Creator Withdrawals');

        // Volver a español
        $this->from(route('marketplace.trends'))
            ->get(route('locale.switch', 'es'))
            ->assertRedirect(route('marketplace.trends'))
            ->assertSessionHas('locale', 'es')
            ->assertCookie(SetLocale::COOKIE_NAME, 'es');

        $this->withSession(['locale' => 'es'])
            ->get(route('marketplace.trends'))
            ->assertOk()
            ->assertSee('lang="es"', false)
            ->assertSee('Tendencias en edenti');
    }

    public function test_locale_cookie_persists_language_and_invalid_locale_returns_404(): void
    {
        $this->withCookie(SetLocale::COOKIE_NAME, 'en')
            ->get(route('login'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Log In');

        $this->get('/locale/fr')->assertNotFound();
    }
}
