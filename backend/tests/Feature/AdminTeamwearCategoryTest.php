<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\TeamwearCategory;
use App\Models\TeamwearItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamwearCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_teamwear_category_and_subcategory(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.teamwear-categories.store'), [
                'name' => 'School Kits',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.teamwear-categories.index'));

        $category = TeamwearCategory::query()->where('type', 'category')->where('name', 'School Kits')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.teamwear-subcategories.store'), [
                'name' => 'House Jerseys',
                'parent_id' => $category->id,
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.teamwear-subcategories.index'));

        $this->assertDatabaseHas('teamwear_categories', [
            'name' => 'House Jerseys',
            'type' => 'subcategory',
            'parent_id' => $category->id,
        ]);
    }

    public function test_admin_can_create_teamwear_with_category_and_placement_flags(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        [$sub] = $this->seedTaxonomy();
        $school = School::query()->create([
            'name' => 'Ananda College',
            'slug' => 'ananda-college',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.teamwear.store'), [
                'school_id' => $school->id,
                'teamwear_category_id' => $sub->id,
                'name' => 'Festival Crew Pack',
                'summary' => 'Event tees',
                'min_quantity' => 24,
                'available_sizes' => ['M', 'L'],
                'color_options_text' => "Black\nWhite",
                'sort_order' => 1,
                'is_active' => '1',
                'show_on_catalog' => '1',
                'show_on_teamwear' => '1',
            ])
            ->assertRedirect(route('admin.teamwear.index'));

        $this->assertDatabaseHas('teamwear_items', [
            'name' => 'Festival Crew Pack',
            'teamwear_category_id' => $sub->id,
            'show_on_catalog' => 1,
            'show_on_teamwear' => 1,
        ]);
    }

    public function test_api_returns_teamwear_categories_and_placement_filters(): void
    {
        [$sub, $parent] = $this->seedTaxonomy();

        TeamwearItem::query()->create([
            'name' => 'Catalog Only',
            'slug' => 'catalog-only',
            'teamwear_category_id' => $sub->id,
            'min_quantity' => 10,
            'available_sizes' => ['M'],
            'color_options' => ['Black'],
            'is_active' => true,
            'show_on_catalog' => true,
            'show_on_teamwear' => false,
            'sort_order' => 1,
        ]);

        TeamwearItem::query()->create([
            'name' => 'Teamwear Only',
            'slug' => 'teamwear-only',
            'teamwear_category_id' => $sub->id,
            'min_quantity' => 10,
            'available_sizes' => ['M'],
            'color_options' => ['Black'],
            'is_active' => true,
            'show_on_catalog' => false,
            'show_on_teamwear' => true,
            'sort_order' => 2,
        ]);

        $this->getJson('/api/teamwear-categories')
            ->assertOk()
            ->assertJsonFragment(['name' => $parent->name, 'type' => 'category'])
            ->assertJsonFragment(['name' => $sub->name, 'type' => 'subcategory']);

        $this->getJson('/api/teamwear?placement=catalog')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'catalog-only'])
            ->assertJsonMissing(['slug' => 'teamwear-only']);

        $this->getJson('/api/teamwear?placement=teamwear')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'teamwear-only'])
            ->assertJsonMissing(['slug' => 'catalog-only']);
    }

    /** @return array{0: TeamwearCategory, 1: TeamwearCategory} */
    private function seedTaxonomy(): array
    {
        $parent = TeamwearCategory::query()->create([
            'name' => 'School Kits',
            'slug' => 'tw-category-school-kits',
            'type' => 'category',
            'sort_order' => 1,
            'is_active' => true,
            'parent_id' => null,
        ]);

        $sub = TeamwearCategory::query()->create([
            'name' => 'House Jerseys',
            'slug' => $parent->id.'-tw-subcategory-house-jerseys',
            'type' => 'subcategory',
            'parent_id' => $parent->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return [$sub, $parent];
    }
}
