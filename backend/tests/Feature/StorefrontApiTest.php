<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Product;
use App\Models\School;
use App\Models\Store;
use App\Models\Tag;
use App\Models\TeamwearCategory;
use App\Models\TeamwearItem;
use Database\Seeders\ContentBlockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_bootstrap_returns_all_catalog_keys_in_one_response(): void
    {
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
            'parent_id' => null,
        ]);

        $sub = Category::query()->create([
            'parent_id' => $category->id,
            'name' => 'Tees',
            'slug' => 'tees',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $online = Store::query()->online()->firstOrFail();

        $product = Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'name' => 'Box Fit Tee',
            'slug' => 'box-fit-tee',
            'price' => 4500,
            'size_stocks' => ['M' => 5, 'L' => 10],
            'is_active' => true,
            'is_featured' => true,
        ]);
        $product->syncStoreStocks([
            $online->id => ['M' => 5, 'L' => 10],
        ], ['M', 'L']);

        Banner::query()->create([
            'title' => 'Hero Drop',
            'placement' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->assertTrue(Tag::query()->where('slug', 'street')->exists());

        $school = School::query()->create([
            'name' => 'Test School',
            'slug' => 'test-school',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $twCategory = TeamwearCategory::query()->create([
            'name' => 'Kits',
            'slug' => 'kits',
            'type' => 'category',
            'sort_order' => 1,
            'is_active' => true,
            'parent_id' => null,
        ]);

        TeamwearItem::query()->create([
            'school_id' => $school->id,
            'teamwear_category_id' => $twCategory->id,
            'name' => 'Home Kit',
            'slug' => 'home-kit',
            'min_quantity' => 10,
            'available_sizes' => ['M', 'L'],
            'color_options' => ['Navy'],
            'sort_order' => 1,
            'is_active' => true,
            'show_on_teamwear' => true,
            'show_on_catalog' => true,
        ]);

        $this->seed(ContentBlockSeeder::class);

        $response = $this->getJson('/api/storefront')
            ->assertOk()
            ->assertJsonStructure([
                'products',
                'categories',
                'banners',
                'teamwear',
                'teamwear_categories',
                'schools',
                'content_blocks',
                'tags',
            ]);

        $response
            ->assertJsonFragment(['slug' => 'box-fit-tee'])
            ->assertJsonFragment(['slug' => 'streetwear'])
            ->assertJsonFragment(['title' => 'Hero Drop'])
            ->assertJsonFragment(['slug' => 'home-kit'])
            ->assertJsonFragment(['slug' => 'kits'])
            ->assertJsonFragment(['slug' => 'test-school'])
            ->assertJsonFragment(['key' => 'header.utility'])
            ->assertJsonFragment(['slug' => 'street']);

        $this->assertIsArray($response->json('products'));
        $this->assertIsArray($response->json('content_blocks'));
        $this->assertGreaterThan(0, ContentBlock::query()->count());
    }
}
