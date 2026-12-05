<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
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

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Heavy Tee',
                'brand_id' => $brand->id,
                'category_id' => $sub->id,
                'price' => 5200,
                'tag' => 'STREET',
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
