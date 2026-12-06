<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_list_tags(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.tags.store'), [
                'name' => 'archive',
                'sort_order' => 10,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.tags.index'));

        $this->assertDatabaseHas('tags', [
            'name' => 'ARCHIVE',
            'slug' => 'archive',
            'is_active' => true,
        ]);

        $tag = Tag::query()->where('slug', 'archive')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.tags.update', $tag), [
                'name' => 'URBAN',
                'sort_order' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.tags.index'));

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'URBAN',
            'slug' => 'urban',
            'sort_order' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tags.index'))
            ->assertOk()
            ->assertSee('URBAN');
    }

    public function test_cannot_delete_tag_with_products(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $tag = Tag::query()->where('name', 'STREET')->firstOrFail();

        $brand = Brand::query()->create([
            'name' => 'Heyraki',
            'slug' => 'heyraki',
            'is_active' => true,
        ]);
        $category = Category::query()->create([
            'name' => 'Streetwear',
            'slug' => 'streetwear',
            'type' => 'category',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $sub = Category::query()->create([
            'parent_id' => $category->id,
            'name' => 'Tees',
            'slug' => 'tees',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'tag_id' => $tag->id,
            'name' => 'Tagged Tee',
            'slug' => 'tagged-tee',
            'price' => 1000,
            'size_stocks' => ['M' => 1],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tags.destroy', $tag))
            ->assertRedirect();

        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
    }

    public function test_api_returns_tag_name_and_filters_by_tag(): void
    {
        $tagStreet = Tag::query()->where('name', 'STREET')->firstOrFail();
        $tagActive = Tag::query()->where('name', 'ACTIVE')->firstOrFail();

        $brand = Brand::query()->create([
            'name' => 'Heyraki',
            'slug' => 'heyraki',
            'is_active' => true,
        ]);
        $category = Category::query()->create([
            'name' => 'Streetwear',
            'slug' => 'streetwear',
            'type' => 'category',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $sub = Category::query()->create([
            'parent_id' => $category->id,
            'name' => 'Tees',
            'slug' => 'tees',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'tag_id' => $tagStreet->id,
            'name' => 'Street Tee',
            'slug' => 'street-tee',
            'price' => 2000,
            'size_stocks' => ['M' => 2],
            'is_active' => true,
        ]);
        Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'tag_id' => $tagActive->id,
            'name' => 'Active Tee',
            'slug' => 'active-tee',
            'price' => 2500,
            'size_stocks' => ['M' => 2],
            'is_active' => true,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'street-tee', 'tag' => 'STREET'])
            ->assertJsonFragment(['slug' => 'active-tee', 'tag' => 'ACTIVE']);

        $this->getJson('/api/products?tag=ACTIVE')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'active-tee'])
            ->assertJsonMissing(['slug' => 'street-tee']);
    }
}
