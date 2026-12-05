<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_works(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_categories_brands_banners_and_products_list(): void
    {
        [$product] = $this->seedCatalog();

        Banner::query()->create([
            'title' => 'Hero Drop',
            'subtitle' => 'New',
            'body' => 'Body',
            'cta_label' => 'Shop',
            'cta_url' => '/shop',
            'placement' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Banner::query()->create([
            'title' => 'Hidden',
            'placement' => 'hero',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'streetwear', 'type' => 'category']);

        $this->getJson('/api/brands')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'heyraki']);

        $this->getJson('/api/banners?placement=hero')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Hero Drop'])
            ->assertJsonMissing(['title' => 'Hidden']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['slug' => $product->slug, 'name' => $product->name]);

        $this->getJson('/api/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('data.slug', $product->slug)
            ->assertJsonPath('data.price', 4500)
            ->assertJsonPath('data.size_stocks.L', 10)
            ->assertJsonPath('data.stock', 20)
            ->assertJsonPath('data.availableSizes', ['M', 'L', 'XL']);
    }

    public function test_inactive_product_is_hidden_from_api(): void
    {
        [, , $inactive] = $this->seedCatalog(withInactive: true);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonMissing(['slug' => $inactive->slug]);

        $this->getJson('/api/products/'.$inactive->slug)
            ->assertNotFound();
    }

    /**
     * @return array{0: Product, 1: Brand, 2?: Product}
     */
    private function seedCatalog(bool $withInactive = false): array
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
            'size_stocks' => ['M' => 5, 'L' => 10, 'XL' => 5],
            'is_active' => true,
            'is_featured' => true,
        ]);
        $product->syncStoreStocks([
            $online->id => ['M' => 5, 'L' => 10, 'XL' => 5],
        ], ['M', 'L', 'XL']);

        if (! $withInactive) {
            return [$product->fresh(), $brand];
        }

        $inactive = Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'name' => 'Hidden Tee',
            'slug' => 'hidden-tee',
            'price' => 1000,
            'size_stocks' => ['M' => 1],
            'is_active' => false,
            'is_featured' => false,
        ]);
        $inactive->syncStoreStocks([
            $online->id => ['M' => 1],
        ], ['M']);

        return [$product->fresh(), $brand, $inactive->fresh()];
    }
}

