<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_members(): void
    {
        $this->withoutVite();

        $this->get(route('admin.members.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_members_list_and_show(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create([
            'email' => 'admin@heyraki.com',
            'password' => 'password',
        ]);

        $member = Member::query()->create([
            'name' => 'Ravin Member',
            'email' => 'ravin@example.com',
            'phone' => '0771234567',
            'whatsapp' => '0777654321',
            'password' => 'password123',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Ravin Member')
            ->assertSee('ravin@example.com')
            ->assertSee('0777654321');

        $this->actingAs($admin)
            ->get(route('admin.members.show', $member))
            ->assertOk()
            ->assertSee('Ravin Member')
            ->assertSee('Order history');
    }
}
