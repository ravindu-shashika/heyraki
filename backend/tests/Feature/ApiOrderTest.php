<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ApiOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_place_whatsapp_order_and_fetch_receipt(): void
    {
        Mail::fake();

        $product = $this->makeProduct();

        $response = $this->postJson('/api/orders', [
            'first_name' => 'Ravin',
            'last_name' => 'Test',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'address' => '12 Main St',
            'city' => 'Colombo',
            'notes' => 'Leave at gate',
            'items' => [
                [
                    'product_id' => $product->id,
                    'size' => 'L',
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.payment_method', 'whatsapp')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total', 9000);

        $orderId = $response->json('data.id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'customer_email' => 'ravin@example.com',
            'payment_method' => 'whatsapp',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_id' => $product->id,
            'size' => 'L',
            'quantity' => 2,
        ]);

        Mail::assertSent(OrderPlacedMail::class);

        $product->refresh();
        $this->assertSame(8, $product->sizeStock('L'));
        $this->assertSame(18, $product->totalStock());

        $this->getJson('/api/orders/'.$orderId)
            ->assertOk()
            ->assertJsonPath('data.id', $orderId)
            ->assertJsonPath('data.customer.email', 'ravin@example.com');
    }

    public function test_order_rejects_invalid_size(): void
    {
        Mail::fake();
        $product = $this->makeProduct();

        $this->postJson('/api/orders', [
            'first_name' => 'Ravin',
            'last_name' => 'Test',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'address' => '12 Main St',
            'city' => 'Colombo',
            'items' => [
                [
                    'product_id' => $product->id,
                    'size' => 'XXL',
                    'quantity' => 1,
                ],
            ],
        ])->assertStatus(422);

        $this->assertSame(0, Order::query()->count());
        Mail::assertNothingSent();
    }

    public function test_order_rejects_when_quantity_exceeds_size_stock(): void
    {
        Mail::fake();
        $product = $this->makeProduct();

        $this->postJson('/api/orders', [
            'first_name' => 'Ravin',
            'last_name' => 'Test',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'address' => '12 Main St',
            'city' => 'Colombo',
            'items' => [
                [
                    'product_id' => $product->id,
                    'size' => 'L',
                    'quantity' => 11,
                ],
            ],
        ])->assertStatus(422);

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(10, $product->fresh()->sizeStock('L'));
        Mail::assertNothingSent();
    }

    public function test_order_validation_requires_customer_fields(): void
    {
        $this->postJson('/api/orders', [
            'items' => [],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'phone', 'address', 'city', 'items']);
    }

    private function makeProduct(): Product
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

        $online = Store::query()->online()->firstOrFail();
        $product->syncStoreStocks([
            $online->id => ['M' => 5, 'L' => 10, 'XL' => 5],
        ], ['M', 'L', 'XL']);

        return $product->fresh();
    }
}

