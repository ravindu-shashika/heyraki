<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\TeamwearItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamwearTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_teamwear_item(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $school = School::query()->create([
            'name' => 'Ananda College',
            'slug' => 'ananda-college',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.teamwear.store'), [
                'school_id' => $school->id,
                'name' => 'Festival Crew Pack',
                'summary' => 'Event tees',
                'description' => 'Bulk custom print',
                'fabric_details' => '100% Cotton',
                'gsm' => '280 GSM',
                'fit' => 'Box Fit',
                'base_price' => 3200,
                'min_quantity' => 24,
                'available_sizes' => ['M', 'L', 'XL'],
                'color_options_text' => "Black\nWhite",
                'lead_time_days' => 14,
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.teamwear.index'));

        $this->assertDatabaseHas('teamwear_items', [
            'name' => 'Festival Crew Pack',
            'slug' => 'festival-crew-pack',
            'school_id' => $school->id,
            'min_quantity' => 24,
            'is_active' => 1,
        ]);

        $item = TeamwearItem::query()->where('slug', 'festival-crew-pack')->firstOrFail();
        $this->assertSame(['M', 'L', 'XL'], $item->available_sizes);
        $this->assertSame(['Black', 'White'], $item->color_options);
    }

    public function test_api_lists_active_teamwear_only(): void
    {
        TeamwearItem::query()->create([
            'name' => 'Active Pack',
            'slug' => 'active-pack',
            'min_quantity' => 10,
            'available_sizes' => ['M'],
            'color_options' => ['Black'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        TeamwearItem::query()->create([
            'name' => 'Hidden Pack',
            'slug' => 'hidden-pack',
            'min_quantity' => 10,
            'available_sizes' => ['M'],
            'color_options' => ['Black'],
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $this->getJson('/api/teamwear')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'active-pack'])
            ->assertJsonMissing(['slug' => 'hidden-pack']);

        $this->getJson('/api/teamwear/active-pack')
            ->assertOk()
            ->assertJsonPath('data.slug', 'active-pack');

        $this->getJson('/api/teamwear/hidden-pack')
            ->assertNotFound();
    }
}
