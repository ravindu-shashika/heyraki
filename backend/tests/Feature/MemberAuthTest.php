<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_register_and_fetch_profile(): void
    {
        $response = $this->postJson('/api/members/register', [
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.member.email', 'ravin@example.com')
            ->assertJsonPath('data.member.phone', '0771234567')
            ->assertJsonPath('data.member.whatsapp', '0777654321')
            ->assertJsonStructure(['data' => ['token', 'member' => ['id', 'name', 'email']]]);

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('members', ['email' => 'ravin@example.com']);

        $this->withToken($token)
            ->getJson('/api/members/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'ravin@example.com');
    }

    public function test_register_validation_requires_fields(): void
    {
        $this->postJson('/api/members/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'whatsapp', 'password']);
    }

    public function test_member_can_login_and_logout(): void
    {
        Member::query()->create([
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
        ]);

        $login = $this->postJson('/api/members/login', [
            'email' => 'ravin@example.com',
            'password' => 'password123',
        ])->assertOk();

        $token = $login->json('data.token');

        $this->withToken($token)
            ->postJson('/api/members/logout')
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/members/me')
            ->assertUnauthorized();
    }

    public function test_invalid_login_is_rejected(): void
    {
        Member::query()->create([
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
        ]);

        $this->postJson('/api/members/login', [
            'email' => 'ravin@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_checkout_with_token_links_member_and_lists_orders(): void
    {
        Mail::fake();

        $register = $this->postJson('/api/members/register', [
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $token = $register->json('data.token');
        $memberId = $register->json('data.member.id');
        $product = $this->makeProduct();

        $this->withToken($token)
            ->postJson('/api/orders', [
                'first_name' => 'Ravin',
                'last_name' => 'Member',
                'email' => 'ravin@example.com',
                'phone' => '0771234567',
                'address' => '12 Main St',
                'city' => 'Colombo',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'size' => 'L',
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertCreated();

        $this->assertDatabaseHas('orders', [
            'member_id' => $memberId,
            'customer_email' => 'ravin@example.com',
        ]);

        $this->withToken($token)
            ->getJson('/api/members/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.email', 'ravin@example.com');
    }

    public function test_register_backfills_guest_orders_by_email(): void
    {
        Mail::fake();
        $product = $this->makeProduct();

        $this->postJson('/api/orders', [
            'first_name' => 'Ravin',
            'last_name' => 'Guest',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'address' => '12 Main St',
            'city' => 'Colombo',
            'items' => [
                [
                    'product_id' => $product->id,
                    'size' => 'M',
                    'quantity' => 1,
                ],
            ],
        ])->assertCreated();

        $order = Order::query()->firstOrFail();
        $this->assertNull($order->member_id);

        $register = $this->postJson('/api/members/register', [
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->assertSame($register->json('data.member.id'), $order->fresh()->member_id);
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
