<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_categories_and_subcategories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        // 1. Ver panel de categorías
        $response = $this->get(route('admin.categories'));
        $response->assertStatus(200);

        // 2. Crear Categoría
        $catResponse = $this->post(route('admin.categories.store'), [
            'name' => 'Fotografía',
            'icon' => 'camera',
        ]);
        $catResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Fotografía', 'slug' => 'fotografia']);

        $category = Category::where('slug', 'fotografia')->first();

        // 3. Crear Subcategoría
        $subResponse = $this->post(route('admin.subcategories.store'), [
            'category_id' => $category->id,
            'name' => 'Retratos Urbanos',
            'description' => 'Fotografías urbanas de alta calidad',
        ]);
        $subResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('subcategories', [
            'category_id' => $category->id,
            'name' => 'Retratos Urbanos',
            'slug' => 'retratos-urbanos',
        ]);

        // 4. Actualizar Subcategoría
        $subcategory = Subcategory::where('slug', 'retratos-urbanos')->first();
        $updateResponse = $this->put(route('admin.subcategories.update', $subcategory), [
            'name' => 'Retratos Street Art',
            'description' => 'Nueva descripción',
        ]);
        $updateResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('subcategories', ['name' => 'Retratos Street Art']);
    }

    public function test_non_admin_cannot_access_category_management(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->get(route('admin.categories'));
        $response->assertStatus(403);
    }
}
