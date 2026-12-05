<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->withoutVite();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_login_and_see_dashboard(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email' => 'admin@heyraki.com',
            'password' => 'password',
        ]);

        $this->get(route('admin.login'))->assertOk();

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@heyraki.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_invalid_login_is_rejected(): void
    {
        $this->withoutVite();

        User::factory()->create([
            'email' => 'admin@heyraki.com',
            'password' => 'password',
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), [
                'email' => 'admin@heyraki.com',
                'password' => 'wrong',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_logout(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
