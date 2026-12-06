<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubcategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_subcategory_under_category(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $category = $this->seedCategory();

        $this->actingAs($admin)
            ->get(route('admin.subcategories.create', [
                'parent_id' => $category->id,
            ]))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.subcategories.store'), [
                'name' => 'Oversized Tees',
                'parent_id' => $category->id,
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.subcategories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Oversized Tees',
            'type' => 'subcategory',
            'parent_id' => $category->id,
        ]);
    }

    public function test_admin_can_update_and_delete_subcategory(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $category = $this->seedCategory();

        $sub = Category::query()->create([
            'parent_id' => $category->id,
            'name' => 'Tees',
            'slug' => $category->id.'-subcategory-tees',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
            'show_in_footer' => false,
            'show_in_series' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.subcategories.update', $sub), [
                'name' => 'Oversized Tees',
                'parent_id' => $category->id,
                'sort_order' => 2,
                'is_active' => '1',
                'show_in_footer' => '1',
                'show_in_series' => '1',
            ])
            ->assertRedirect(route('admin.subcategories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $sub->id,
            'name' => 'Oversized Tees',
            'type' => 'subcategory',
            'show_in_footer' => 1,
            'show_in_series' => 1,
        ]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Oversized Tees',
                'show_in_footer' => true,
                'show_in_series' => true,
            ]);

        $this->actingAs($admin)
            ->delete(route('admin.subcategories.destroy', $sub))
            ->assertRedirect(route('admin.subcategories.index'));

        $this->assertDatabaseMissing('categories', [
            'id' => $sub->id,
        ]);
    }

    public function test_subcategory_requires_category_parent(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.subcategories.create'))
            ->post(route('admin.subcategories.store'), [
                'name' => 'Hoodies',
                'sort_order' => 0,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.subcategories.create'))
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseMissing('categories', [
            'name' => 'Hoodies',
            'type' => 'subcategory',
        ]);
    }

    public function test_subcategory_rejects_non_category_parent(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $category = $this->seedCategory();

        $otherSub = Category::query()->create([
            'parent_id' => $category->id,
            'name' => 'Existing',
            'slug' => 'existing-sub',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.subcategories.create'))
            ->post(route('admin.subcategories.store'), [
                'name' => 'Bad Parent',
                'parent_id' => $otherSub->id,
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('parent_id');
    }

    public function test_categories_form_cannot_create_subcategory_type(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Should Be Root',
                'type' => 'subcategory',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Should Be Root',
            'type' => 'category',
            'parent_id' => null,
        ]);
    }

    private function seedCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Streetwear',
            'slug' => 'category-streetwear',
            'type' => 'category',
            'sort_order' => 1,
            'is_active' => true,
            'parent_id' => null,
        ]);
    }
}
