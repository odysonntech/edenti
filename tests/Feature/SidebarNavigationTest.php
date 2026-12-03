<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\News;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sidebar_tabs_render_their_dedicated_views_and_filter_correctly(): void
    {
        $creator = User::factory()->create(['name' => 'Creador Demo']);

        $soundsCat = Category::create(['name' => 'Sounds', 'slug' => 'sounds']);
        $musicCat = Category::create(['name' => 'Music', 'slug' => 'music']);
        $imageCat = Category::create(['name' => 'Image', 'slug' => 'image']);
        $videoCat = Category::create(['name' => 'Videos', 'slug' => 'videos']);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $soundsCat->id,
            'title' => 'Pack Drum 808',
            'slug' => 'pack-drum-808',
            'price' => 25.00,
            'type_label' => 'Sound',
            'sales_count' => 10,
            'likes_count' => 5,
            'status' => 'published',
        ]);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $musicCat->id,
            'title' => 'Lo-Fi Beats Vol 1',
            'slug' => 'lofi-beats-vol-1',
            'price' => 30.00,
            'type_label' => 'Music',
            'sales_count' => 2,
            'likes_count' => 15,
            'status' => 'published',
        ]);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $imageCat->id,
            'title' => 'Cover Art Pack',
            'slug' => 'cover-art-pack',
            'price' => 18.00,
            'type_label' => 'Image pack',
            'sales_count' => 5,
            'likes_count' => 8,
            'status' => 'published',
        ]);

        Product::create([
            'user_id' => $creator->id,
            'category_id' => $videoCat->id,
            'title' => 'VFX Overlays 4K',
            'slug' => 'vfx-overlays-4k',
            'price' => 45.00,
            'type_label' => 'Video Pack',
            'sales_count' => 1,
            'likes_count' => 2,
            'status' => 'published',
        ]);

        News::create([
            'user_id' => $creator->id,
            'title' => 'Novedad Oficial',
            'slug' => 'novedad-oficial',
            'category' => 'Lanzamiento',
            'content' => 'Contenido de prueba para noticias.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        // 1. Home
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Nueva librería')
            ->assertSee('Sounds');

        // 2. Trends (y compatibilidad ?sort=trends)
        $this->get(route('marketplace.trends'))
            ->assertOk()
            ->assertSee('Tendencias en edenti')
            ->assertSee('Pack Drum 808');

        $this->get(route('home', ['sort' => 'trends']))
            ->assertOk()
            ->assertSee('Tendencias en edenti');

        // 3. Noticias
        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('Novedad Oficial');

        // 4. Products -> All
        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Todo el Catálogo')
            ->assertSee('Pack Drum 808')
            ->assertSee('Cover Art Pack')
            ->assertSee('VFX Overlays 4K');

        // 5. Products -> Sounds (incluye sounds y music, excluye image y videos)
        $this->get(route('marketplace.category', 'sounds'))
            ->assertOk()
            ->assertSee('Sounds & Music')
            ->assertSee('Pack Drum 808')
            ->assertSee('Lo-Fi Beats Vol 1')
            ->assertDontSee('Cover Art Pack')
            ->assertDontSee('VFX Overlays 4K');

        // 6. Products -> Image (solo image)
        $this->get(route('marketplace.category', 'image'))
            ->assertOk()
            ->assertSee('Image & Diseño Visual')
            ->assertSee('Cover Art Pack')
            ->assertDontSee('Pack Drum 808')
            ->assertDontSee('VFX Overlays 4K');

        // 7. Products -> Videos (solo videos)
        $this->get(route('marketplace.category', 'videos'))
            ->assertOk()
            ->assertSee('Videos & Motion')
            ->assertSee('VFX Overlays 4K')
            ->assertDontSee('Pack Drum 808')
            ->assertDontSee('Cover Art Pack');
    }
}
