<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStoreStock;
use App\Models\Store;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStoreStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_store(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.stores.store'), [
                'name' => 'Colombo Flagship',
                'city' => 'Colombo',
                'address' => 'Horton Place',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.stores.index'));

        $this->assertDatabaseHas('stores', [
            'name' => 'Colombo Flagship',
            'city' => 'Colombo',
            'is_online' => false,
        ]);
    }

    public function test_admin_can_create_product_with_per_store_size_stock(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        [$brand, $sub, $online, $physical, $tag] = $this->seedCatalogBase();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Matrix Tee',
                'brand_id' => $brand->id,
                'category_id' => $sub->id,
                'price' => 4000,
                'tag_id' => $tag->id,
                'sizes' => ['M', 'L'],
                'store_ids' => [$online->id, $physical->id],
                'store_stocks' => [
                    $online->id => ['M' => 5, 'L' => 3],
                    $physical->id => ['M' => 2, 'L' => 1],
                ],
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('slug', 'matrix-tee')->firstOrFail();

        $this->assertDatabaseHas('product_store_stocks', [
            'product_id' => $product->id,
            'store_id' => $online->id,
            'size' => 'M',
            'quantity' => 5,
        ]);
        $this->assertDatabaseHas('product_store_stocks', [
            'product_id' => $product->id,
            'store_id' => $physical->id,
            'size' => 'L',
            'quantity' => 1,
        ]);

        $product->refresh();
        $this->assertSame(11, $product->stock);
        $this->assertEqualsCanonicalizing(['M' => 7, 'L' => 4], $product->normalizedSizeStocks());
    }

    public function test_order_decrements_online_store_only(): void
    {
        $this->withoutVite();
        [$brand, $sub, $online, $physical, $tag] = $this->seedCatalogBase();

        $product = Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'name' => 'Order Tee',
            'slug' => 'order-tee',
            'price' => 3000,
            'tag_id' => $tag->id,
            'size_stocks' => ['M' => 6],
            'is_active' => true,
        ]);
        $product->syncStoreStocks([
            $online->id => ['M' => 4],
            $physical->id => ['M' => 2],
        ], ['M']);

        $this->postJson('/api/orders', [
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'a@b.com',
            'phone' => '0771234567',
            'address' => 'Addr',
            'city' => 'Colombo',
            'items' => [
                ['product_id' => $product->id, 'size' => 'M', 'quantity' => 2],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('product_store_stocks', [
            'product_id' => $product->id,
            'store_id' => $online->id,
            'size' => 'M',
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('product_store_stocks', [
            'product_id' => $product->id,
            'store_id' => $physical->id,
            'size' => 'M',
            'quantity' => 2,
        ]);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_order_rejects_online_oversell(): void
    {
        $this->withoutVite();
        [$brand, $sub, $online, $physical, $tag] = $this->seedCatalogBase();

        $product = Product::query()->create([
            'brand_id' => $brand->id,
            'category_id' => $sub->id,
            'name' => 'Low Stock Tee',
            'slug' => 'low-stock-tee',
            'price' => 3000,
            'tag_id' => $tag->id,
            'size_stocks' => ['M' => 5],
            'is_active' => true,
        ]);
        $product->syncStoreStocks([
            $online->id => ['M' => 1],
            $physical->id => ['M' => 4],
        ], ['M']);

        $this->postJson('/api/orders', [
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'a@b.com',
            'phone' => '0771234567',
            'address' => 'Addr',
            'city' => 'Colombo',
            'items' => [
                ['product_id' => $product->id, 'size' => 'M', 'quantity' => 2],
            ],
        ])->assertStatus(422);

        $this->assertSame(1, ProductStoreStock::query()
            ->where('product_id', $product->id)
            ->where('store_id', $online->id)
            ->where('size', 'M')
            ->value('quantity'));
    }

    /**
     * @return array{0: Brand, 1: Category, 2: Store, 3: Store, 4: Tag}
     */
    private function seedCatalogBase(): array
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
        ]);

        $sub = Category::query()->create([
            'parent_id' => $category->id,
            'name' => 'Tees',
            'slug' => 'tees',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $tag = Tag::query()->where('name', 'STREET')->firstOrFail();

        $online = Store::query()->online()->firstOrFail();
        $physical = Store::query()->create([
            'name' => 'Colombo Flagship',
            'slug' => 'colombo-flagship',
            'city' => 'Colombo',
            'address' => 'Horton Place',
            'is_online' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return [$brand, $sub, $online, $physical, $tag];
    }
}
