<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_cannot_update_profile_or_password(): void
    {
        $this->patchJson('/api/members/me', [
            'name' => 'Nope',
            'email' => 'nope@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0771234567',
        ])->assertUnauthorized();

        $this->putJson('/api/members/password', [
            'current_password' => 'password123',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertUnauthorized();
    }

    public function test_member_can_update_profile(): void
    {
        $token = $this->registerAndToken();

        $this->withToken($token)
            ->patchJson('/api/members/me', [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'phone' => '0771111111',
                'whatsapp' => '0772222222',
                'address' => '88 Flower Rd',
                'city' => 'Kandy',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.email', 'updated@example.com')
            ->assertJsonPath('data.phone', '0771111111')
            ->assertJsonPath('data.whatsapp', '0772222222')
            ->assertJsonPath('data.address', '88 Flower Rd')
            ->assertJsonPath('data.city', 'Kandy');

        $this->assertDatabaseHas('members', [
            'email' => 'updated@example.com',
            'address' => '88 Flower Rd',
            'city' => 'Kandy',
        ]);
    }

    public function test_profile_rejects_invalid_phone(): void
    {
        $token = $this->registerAndToken();

        $this->withToken($token)
            ->patchJson('/api/members/me', [
                'name' => 'Ravin',
                'email' => 'ravin@example.com',
                'phone' => '123',
                'whatsapp' => '0771234567',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_member_can_change_password(): void
    {
        $token = $this->registerAndToken();

        $this->withToken($token)
            ->putJson('/api/members/password', [
                'current_password' => 'password123',
                'password' => 'newpassword1',
                'password_confirmation' => 'newpassword1',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Password updated.');

        $this->postJson('/api/members/login', [
            'email' => 'ravin@example.com',
            'password' => 'newpassword1',
        ])->assertOk();

        $this->postJson('/api/members/login', [
            'email' => 'ravin@example.com',
            'password' => 'password123',
        ])->assertStatus(422);
    }

    public function test_password_change_rejects_wrong_current_password(): void
    {
        $token = $this->registerAndToken();

        $this->withToken($token)
            ->putJson('/api/members/password', [
                'current_password' => 'wrong-password',
                'password' => 'newpassword1',
                'password_confirmation' => 'newpassword1',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);
    }

    private function registerAndToken(): string
    {
        $response = $this->postJson('/api/members/register', [
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        return $response->json('data.token');
    }
}
