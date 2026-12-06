<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\School;
use App\Models\TeamwearItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSchoolTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_school_with_logo(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.schools.store'), [
                'name' => 'Royal College',
                'sort_order' => 1,
                'is_active' => '1',
                'logo' => UploadedFile::fake()->image('royal.png', 200, 200),
            ])
            ->assertRedirect(route('admin.schools.index'));

        $school = School::query()->where('slug', 'royal-college')->firstOrFail();
        $this->assertNotNull($school->logo_path);
        $this->assertTrue(Storage::disk('public')->exists($school->logo_path));
        $this->assertTrue($school->is_active);
    }

    public function test_api_lists_active_schools_and_filters_teamwear(): void
    {
        $royal = School::query()->create([
            'name' => 'Royal College',
            'slug' => 'royal-college',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        School::query()->create([
            'name' => 'Hidden School',
            'slug' => 'hidden-school',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $visakha = School::query()->create([
            'name' => 'Visakha',
            'slug' => 'visakha',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        TeamwearItem::query()->create([
            'school_id' => $royal->id,
            'name' => 'Royal Kit',
            'slug' => 'royal-kit',
            'min_quantity' => 10,
            'available_sizes' => ['M'],
            'color_options' => ['Blue'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        TeamwearItem::query()->create([
            'school_id' => $visakha->id,
            'name' => 'Visakha Kit',
            'slug' => 'visakha-kit',
            'min_quantity' => 10,
            'available_sizes' => ['L'],
            'color_options' => ['Green'],
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $this->getJson('/api/schools')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'royal-college'])
            ->assertJsonFragment(['slug' => 'visakha'])
            ->assertJsonMissing(['slug' => 'hidden-school']);

        $this->getJson('/api/teamwear?school=royal-college')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'royal-kit'])
            ->assertJsonMissing(['slug' => 'visakha-kit']);

        $this->getJson('/api/teamwear/royal-kit')
            ->assertOk()
            ->assertJsonPath('data.school.slug', 'royal-college');
    }

    public function test_banners_accept_teamwear_placement(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.banners.store'), [
                'title' => 'School Kits',
                'subtitle' => 'Teamwear',
                'body' => 'Browse packs',
                'cta_label' => 'Browse',
                'cta_url' => '/#teamwear',
                'placement' => 'teamwear',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseHas('banners', [
            'title' => 'School Kits',
            'placement' => 'teamwear',
            'is_active' => 1,
        ]);

        Banner::query()->create([
            'title' => 'API Teamwear Banner',
            'placement' => 'teamwear',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->getJson('/api/banners?placement=teamwear')
            ->assertOk()
            ->assertJsonFragment(['title' => 'API Teamwear Banner'])
            ->assertJsonFragment(['title' => 'School Kits']);
    }

    public function test_banners_accept_home_featured_placement(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.banners.store'), [
                'title' => 'Archive Promo',
                'subtitle' => 'Curated',
                'body' => 'New drops in archive',
                'cta_label' => 'Shop Tees',
                'cta_url' => '/#shop',
                'placement' => 'home_featured',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseHas('banners', [
            'title' => 'Archive Promo',
            'placement' => 'home_featured',
            'is_active' => 1,
        ]);

        Banner::query()->create([
            'title' => 'API Featured Banner',
            'placement' => 'home_featured',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->getJson('/api/banners?placement=home_featured')
            ->assertOk()
            ->assertJsonFragment(['title' => 'API Featured Banner'])
            ->assertJsonFragment(['title' => 'Archive Promo']);
    }
}
