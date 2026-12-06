<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_brand_category_and_product(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.brands.store'), [
                'name' => 'Nova',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseHas('brands', ['name' => 'Nova', 'slug' => 'nova']);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Streetwear',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('name', 'Streetwear')->where('type', 'category')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.subcategories.store'), [
                'name' => 'Tees',
                'parent_id' => $category->id,
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.subcategories.index'));

        $sub = Category::query()->where('name', 'Tees')->where('type', 'subcategory')->firstOrFail();
        $brand = Brand::query()->where('name', 'Nova')->firstOrFail();
        $online = Store::query()->online()->firstOrFail();
        $tag = Tag::query()->where('name', 'STREET')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Heavy Tee',
                'brand_id' => $brand->id,
                'category_id' => $sub->id,
                'price' => 5200,
                'tag_id' => $tag->id,
                'sizes' => ['M', 'L'],
                'store_ids' => [$online->id],
                'store_stocks' => [
                    $online->id => ['M' => 4, 'L' => 6],
                ],
                'is_active' => '1',
                'is_featured' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Heavy Tee',
            'slug' => 'heavy-tee',
            'price' => 5200,
            'stock' => 10,
        ]);

        $this->assertDatabaseHas('product_store_stocks', [
            'store_id' => $online->id,
            'size' => 'M',
            'quantity' => 4,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'heavy-tee'])
            ->assertJsonPath('data.0.size_stocks.M', 4)
            ->assertJsonPath('data.0.size_stocks.L', 6);
    }

    public function test_admin_can_save_product_size_chart_and_api_returns_it(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $brand = Brand::query()->create([
            'name' => 'Chart Brand',
            'slug' => 'chart-brand',
            'is_active' => true,
        ]);
        $parent = Category::query()->create([
            'name' => 'Tops',
            'slug' => 'tops-test',
            'type' => 'category',
            'sort_order' => 1,
            'is_active' => true,
            'parent_id' => null,
        ]);
        $sub = Category::query()->create([
            'name' => 'T-Shirts',
            'slug' => 't-shirts-test',
            'type' => 'subcategory',
            'sort_order' => 1,
            'is_active' => true,
            'parent_id' => $parent->id,
        ]);
        $online = Store::query()->online()->firstOrFail();
        $tag = Tag::query()->where('name', 'STREET')->firstOrFail();

        $chart = [
            'unit' => 'in',
            'measures' => ['Chest', 'Length', 'Shoulder'],
            'rows' => [
                'M' => ['Chest' => '42.5', 'Length' => '28.5', 'Shoulder' => '21.5'],
                'L' => ['Chest' => '45.0', 'Length' => '29.5', 'Shoulder' => '22.5'],
            ],
        ];

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Chart Tee',
                'brand_id' => $brand->id,
                'category_id' => $sub->id,
                'price' => 4000,
                'tag_id' => $tag->id,
                'sizes' => ['M', 'L'],
                'store_ids' => [$online->id],
                'store_stocks' => [
                    $online->id => ['M' => 3, 'L' => 3],
                ],
                'size_chart_json' => json_encode($chart),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('slug', 'chart-tee')->firstOrFail();
        $this->assertSame('in', $product->size_chart['unit'] ?? null);
        $this->assertSame('42.5', $product->size_chart['rows']['M']['Chest'] ?? null);

        $this->getJson('/api/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('data.size_chart.unit', 'in')
            ->assertJsonPath('data.size_chart.rows.M.Chest', '42.5')
            ->assertJsonPath('data.size_chart.measures.0', 'Chest');
    }

    public function test_admin_can_update_order_status(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $order = Order::query()->create([
            'order_number' => 'HRK-TEST-001',
            'customer_first_name' => 'A',
            'customer_last_name' => 'B',
            'customer_email' => 'a@b.com',
            'customer_phone' => '077',
            'customer_address' => 'Addr',
            'customer_city' => 'Colombo',
            'payment_method' => 'cod',
            'status' => 'pending',
            'subtotal' => 1000,
            'total' => 1000,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), [
                'status' => 'shipped',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'shipped',
        ]);
    }

    public function test_admin_product_index_requires_auth(): void
    {
        $this->withoutVite();

        $this->get(route('admin.products.index'))
            ->assertRedirect(route('admin.login'));
    }
}
