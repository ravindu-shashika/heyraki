<?php

namespace Tests\Feature;

use App\Models\TeamwearItem;
use App\Models\TeamwearPreorder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamwearPreorderTest extends TestCase
{
    use RefreshDatabase;

    private function makeItem(array $overrides = []): TeamwearItem
    {
        return TeamwearItem::query()->create(array_merge([
            'name' => 'Festival Crew Pack',
            'slug' => 'festival-crew-pack',
            'min_quantity' => 2,
            'available_sizes' => ['S', 'M', 'L'],
            'color_options' => ['Black', 'White'],
            'is_active' => true,
            'sort_order' => 1,
            'size_chart' => [
                'unit' => 'in',
                'measures' => ['Chest'],
                'rows' => ['M' => ['Chest' => '42']],
            ],
        ], $overrides));
    }

    public function test_create_preorder_returns_token_and_organizer_is_not_a_member(): void
    {
        $item = $this->makeItem();

        $response = $this->postJson('/api/teamwear-preorders', [
            'slug' => $item->slug,
            'organizer_name' => 'Amal Perera',
            'organizer_phone' => '0771234567',
            'quantity' => 3,
            'color' => 'Black',
            'event_name' => 'Inter-house',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.members_count', 0)
            ->assertJsonPath('data.collect_fields.0.key', 'size');

        $token = $response->json('data.share_token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('teamwear_preorders', [
            'teamwear_item_id' => $item->id,
            'organizer_name' => 'Amal Perera',
            'quantity' => 3,
        ]);
        $this->assertDatabaseCount('teamwear_preorder_members', 0);
    }

    public function test_create_preorder_rejected_when_show_preorder_disabled(): void
    {
        $item = $this->makeItem(['show_preorder' => false]);

        $this->postJson('/api/teamwear-preorders', [
            'slug' => $item->slug,
            'organizer_name' => 'Amal Perera',
            'organizer_phone' => '0771234567',
            'quantity' => 3,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        $this->assertDatabaseCount('teamwear_preorders', 0);
    }

    public function test_members_fill_capacity_and_extra_is_rejected(): void
    {
        $item = $this->makeItem(['min_quantity' => 1]);

        $create = $this->postJson('/api/teamwear-preorders', [
            'slug' => $item->slug,
            'organizer_name' => 'Organizer',
            'organizer_phone' => '0771234567',
            'quantity' => 2,
        ])->assertCreated();

        $token = $create->json('data.share_token');

        $this->getJson('/api/teamwear-preorders/'.$token)
            ->assertOk()
            ->assertJsonPath('data.item.size_chart.unit', 'in')
            ->assertJsonPath('data.slots_remaining', 2);

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member One',
            'phone' => '0711111111',
            'size' => 'M',
        ])->assertCreated();

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member Two',
            'phone' => '0722222222',
            'size' => 'L',
        ])->assertCreated();

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member Three',
            'phone' => '0733333333',
            'size' => 'S',
        ])->assertStatus(422);

        $this->getJson('/api/teamwear-preorders/'.$token)
            ->assertOk()
            ->assertJsonPath('data.members_count', 2)
            ->assertJsonPath('data.accepting_members', false);
    }

    public function test_admin_can_raise_quantity_and_cannot_go_below_filled(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $item = $this->makeItem(['min_quantity' => 1]);

        $preorder = TeamwearPreorder::query()->create([
            'teamwear_item_id' => $item->id,
            'organizer_name' => 'Org',
            'organizer_phone' => '0771234567',
            'quantity' => 2,
            'collect_fields' => ['size'],
            'status' => 'open',
        ]);

        $token = $preorder->share_token;

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'A',
            'phone' => '0711111111',
            'size' => 'M',
        ])->assertCreated();
        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'B',
            'phone' => '0722222222',
            'size' => 'L',
        ])->assertCreated();

        $this->actingAs($admin)
            ->patch(route('admin.preorders.quantity', $preorder), ['quantity' => 1])
            ->assertSessionHasErrors('quantity');

        $this->actingAs($admin)
            ->patch(route('admin.preorders.quantity', $preorder), ['quantity' => 3])
            ->assertRedirect();

        $preorder->refresh();
        $this->assertSame(3, (int) $preorder->quantity);

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'C',
            'phone' => '0733333333',
            'size' => 'S',
        ])->assertCreated();
    }

    public function test_collect_fields_are_required_on_join(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $item = $this->makeItem(['min_quantity' => 1]);

        $preorder = TeamwearPreorder::query()->create([
            'teamwear_item_id' => $item->id,
            'organizer_name' => 'Org',
            'organizer_phone' => '0771234567',
            'quantity' => 5,
            'collect_fields' => ['size'],
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.preorders.collect-fields', $preorder), [
                'collect_fields' => ['size', 'hand_size'],
            ])
            ->assertRedirect();

        $token = $preorder->fresh()->share_token;

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member',
            'phone' => '0711111111',
            'size' => 'M',
        ])->assertStatus(422);

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member',
            'phone' => '0711111111',
            'size' => 'M',
            'hand_size' => '8',
        ])->assertCreated()
            ->assertJsonPath('data.preorder.members_count', 1);
    }

    public function test_custom_collect_fields_are_required_on_join(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $item = $this->makeItem(['min_quantity' => 1]);

        $preorder = TeamwearPreorder::query()->create([
            'teamwear_item_id' => $item->id,
            'organizer_name' => 'Org',
            'organizer_phone' => '0771234567',
            'quantity' => 5,
            'collect_fields' => ['size'],
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.preorders.collect-fields', $preorder), [
                'collect_fields' => ['size'],
                'custom_labels' => ['Jersey number'],
                'custom_keys' => ['jersey_number'],
            ])
            ->assertRedirect();

        $preorder->refresh();
        $this->assertSame(['size', 'jersey_number'], $preorder->collect_fields);
        $this->assertSame(['jersey_number' => 'Jersey number'], $preorder->custom_collect_fields);

        $token = $preorder->share_token;

        $this->getJson('/api/teamwear-preorders/'.$token)
            ->assertOk()
            ->assertJsonFragment(['key' => 'jersey_number', 'label' => 'Jersey number']);

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member',
            'phone' => '0711111111',
            'size' => 'M',
        ])->assertStatus(422);

        $this->postJson('/api/teamwear-preorders/'.$token.'/members', [
            'name' => 'Member',
            'phone' => '0711111111',
            'size' => 'M',
            'jersey_number' => '12',
        ])->assertCreated()
            ->assertJsonPath('data.preorder.members_count', 1);

        $this->assertDatabaseHas('teamwear_preorder_members', [
            'teamwear_preorder_id' => $preorder->id,
            'name' => 'Member',
        ]);

        $member = $preorder->members()->first();
        $this->assertSame('12', $member?->answers['jersey_number'] ?? null);
    }

    public function test_admin_can_set_delivery_date_with_status(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $item = $this->makeItem(['min_quantity' => 1]);

        $preorder = TeamwearPreorder::query()->create([
            'teamwear_item_id' => $item->id,
            'organizer_name' => 'Org',
            'organizer_phone' => '0771234567',
            'quantity' => 5,
            'collect_fields' => ['size'],
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.preorders.status', $preorder), [
                'status' => 'open',
                'delivery_date' => '2026-05-20',
            ])
            ->assertRedirect();

        $preorder->refresh();
        $this->assertSame('2026-05-20', $preorder->delivery_date?->format('Y-m-d'));

        $this->actingAs($admin)
            ->get(route('admin.preorders.show', $preorder))
            ->assertOk()
            ->assertSee('name="delivery_date"', false)
            ->assertSee('value="2026-05-20"', false);

        $this->actingAs($admin)
            ->get(route('admin.preorders.index'))
            ->assertOk()
            ->assertSee('2026-05-20');
    }

    public function test_closed_preorder_rejects_members(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $item = $this->makeItem(['min_quantity' => 1]);

        $preorder = TeamwearPreorder::query()->create([
            'teamwear_item_id' => $item->id,
            'organizer_name' => 'Org',
            'organizer_phone' => '0771234567',
            'quantity' => 5,
            'collect_fields' => ['size'],
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.preorders.status', $preorder), ['status' => 'closed'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.preorders.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.preorders.show', $preorder))
            ->assertOk();

        $this->postJson('/api/teamwear-preorders/'.$preorder->share_token.'/members', [
            'name' => 'Member',
            'phone' => '0711111111',
            'size' => 'M',
        ])->assertStatus(422);
    }
}
