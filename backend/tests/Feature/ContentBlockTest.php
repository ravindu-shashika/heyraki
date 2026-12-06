<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Models\User;
use Database\Seeders\ContentBlockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_returns_seeded_content_blocks(): void
    {
        $this->seed(ContentBlockSeeder::class);

        $this->getJson('/api/content-blocks')
            ->assertOk()
            ->assertJsonFragment(['key' => 'header.utility'])
            ->assertJsonFragment(['key' => 'about.hero_title'])
            ->assertJsonFragment(['key' => 'footer.blurb'])
            ->assertJsonFragment(['key' => 'teamwear.school_eyebrow', 'body' => 'Teamwear Collection']);
    }

    public function test_admin_content_index_shows_page_cards(): void
    {
        $this->withoutVite();
        $this->seed(ContentBlockSeeder::class);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.content-blocks.index'))
            ->assertOk()
            ->assertSee('Site Content')
            ->assertSee('Home')
            ->assertSee('About')
            ->assertSee('Teamwear')
            ->assertSee('Edit page');
    }

    public function test_admin_can_open_page_designer(): void
    {
        $this->withoutVite();
        $this->seed(ContentBlockSeeder::class);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.content-blocks.pages.edit', 'about'))
            ->assertOk()
            ->assertSee('About designer')
            ->assertSee('Live page preview')
            ->assertSee('contenteditable', false)
            ->assertSee('designer-editable', false)
            ->assertSee('about.hero_title');
    }

    public function test_admin_can_batch_update_page_blocks(): void
    {
        $this->withoutVite();
        $this->seed(ContentBlockSeeder::class);
        $admin = User::factory()->create();

        $eyebrow = ContentBlock::query()->where('key', 'footer.blurb')->firstOrFail();
        $facebook = ContentBlock::query()->where('key', 'footer.facebook')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.content-blocks.pages.update', 'footer'), [
                'blocks' => [
                    $eyebrow->id => [
                        'body' => 'Updated footer blurb for Colombo.',
                        'font_size' => '1rem',
                        'color' => '#E11D48',
                        'background_color' => '',
                        'font_weight' => '700',
                        'letter_spacing' => '',
                        'sort_order' => 60,
                    ],
                    $facebook->id => [
                        'body' => 'heyraki.official',
                        'url' => 'https://facebook.com/heyraki',
                        'font_size' => '12px',
                        'color' => '#18181b',
                        'background_color' => '',
                        'font_weight' => '700',
                        'letter_spacing' => '',
                        'sort_order' => 61,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.content-blocks.pages.edit', 'footer'));

        $eyebrow->refresh();
        $facebook->refresh();

        $this->assertSame('Updated footer blurb for Colombo.', $eyebrow->body);
        $this->assertSame('1rem', $eyebrow->styles['fontSize'] ?? null);
        $this->assertSame('#E11D48', $eyebrow->styles['color'] ?? null);
        $this->assertSame('heyraki.official', $facebook->body);
        $this->assertSame('https://facebook.com/heyraki', $facebook->url);

        $this->getJson('/api/content-blocks')
            ->assertOk()
            ->assertJsonFragment([
                'key' => 'footer.blurb',
                'body' => 'Updated footer blurb for Colombo.',
            ])
            ->assertJsonFragment([
                'key' => 'footer.facebook',
                'body' => 'heyraki.official',
                'url' => 'https://facebook.com/heyraki',
            ]);
    }

    public function test_admin_single_edit_redirects_to_page_designer(): void
    {
        $this->withoutVite();
        $this->seed(ContentBlockSeeder::class);
        $admin = User::factory()->create();
        $block = ContentBlock::query()->where('key', 'home.drops_title')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.content-blocks.edit', $block))
            ->assertRedirect(route('admin.content-blocks.pages.edit', [
                'group' => 'home',
                'focus' => 'home.drops_title',
            ]));
    }

    public function test_admin_can_update_single_content_block_styles_and_body(): void
    {
        $this->withoutVite();
        $this->seed(ContentBlockSeeder::class);
        $admin = User::factory()->create();
        $block = ContentBlock::query()->where('key', 'footer.blurb')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.content-blocks.update', $block), [
                'label' => $block->label,
                'body' => 'Single update footer blurb.',
                'font_size' => '1rem',
                'color' => '#E11D48',
                'background_color' => '',
                'font_weight' => '700',
                'letter_spacing' => '',
                'sort_order' => 60,
            ])
            ->assertRedirect(route('admin.content-blocks.pages.edit', 'footer'));

        $block->refresh();
        $this->assertSame('Single update footer blurb.', $block->body);
        $this->assertSame('#E11D48', $block->styles['color'] ?? null);
    }
}
