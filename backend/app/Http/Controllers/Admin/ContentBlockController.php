<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentBlock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentBlockController extends Controller
{
    /** @return array<string, array{title: string, description: string}> */
    public static function pages(): array
    {
        return [
            'header' => [
                'title' => 'Header',
                'description' => 'Utility bar text above the main navigation.',
            ],
            'home' => [
                'title' => 'Home',
                'description' => 'Latest drops and featured tees copy on the homepage.',
            ],
            'about' => [
                'title' => 'About',
                'description' => 'About hero and brand pillars.',
            ],
            'contact' => [
                'title' => 'Contact',
                'description' => 'Contact intro and email details.',
            ],
            'footer' => [
                'title' => 'Footer',
                'description' => 'Footer blurb and social handles.',
            ],
            'teamwear' => [
                'title' => 'Teamwear',
                'description' => 'Teamwear hub labels and empty state.',
            ],
        ];
    }

    public function index(): View
    {
        $counts = ContentBlock::query()
            ->selectRaw('`group`, COUNT(*) as aggregate')
            ->groupBy('group')
            ->pluck('aggregate', 'group');

        $pages = collect(self::pages())->map(function (array $meta, string $group) use ($counts) {
            return [
                'group' => $group,
                'title' => $meta['title'],
                'description' => $meta['description'],
                'count' => (int) ($counts[$group] ?? 0),
            ];
        })->values();

        return view('admin.content-blocks.index', compact('pages'));
    }

    public function editPage(string $group): View|RedirectResponse
    {
        if (! array_key_exists($group, self::pages())) {
            return redirect()
                ->route('admin.content-blocks.index')
                ->with('error', 'Unknown content page.');
        }

        $meta = self::pages()[$group];
        $blocks = ContentBlock::query()
            ->where('group', $group)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();

        return view('admin.content-blocks.designer', [
            'group' => $group,
            'pageTitle' => $meta['title'],
            'pageDescription' => $meta['description'],
            'blocks' => $blocks,
            'blocksByKey' => $blocks->keyBy('key'),
            'focusKey' => request()->string('focus')->toString() ?: null,
            'fontSizes' => $this->fontSizes(),
            'fontWeights' => ['400', '500', '600', '700', '800'],
        ]);
    }

    public function updatePage(Request $request, string $group): RedirectResponse
    {
        if (! array_key_exists($group, self::pages())) {
            return redirect()
                ->route('admin.content-blocks.index')
                ->with('error', 'Unknown content page.');
        }

        $blockIds = ContentBlock::query()
            ->where('group', $group)
            ->pluck('id')
            ->all();

        $data = $request->validate([
            'blocks' => ['required', 'array'],
            'blocks.*.body' => ['nullable', 'string'],
            'blocks.*.url' => ['nullable', 'string', 'max:500'],
            'blocks.*.font_size' => ['nullable', 'string', 'max:40'],
            'blocks.*.color' => ['nullable', 'string', 'max:40'],
            'blocks.*.background_color' => ['nullable', 'string', 'max:40'],
            'blocks.*.font_weight' => ['nullable', 'string', 'max:40'],
            'blocks.*.letter_spacing' => ['nullable', 'string', 'max:40'],
            'blocks.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        /** @var array<string, array<string, mixed>> $incoming */
        $incoming = $data['blocks'];

        foreach ($incoming as $id => $payload) {
            $id = (int) $id;
            if (! in_array($id, $blockIds, true)) {
                continue;
            }

            $block = ContentBlock::query()->find($id);
            if (! $block) {
                continue;
            }

            $url = isset($payload['url']) ? trim((string) $payload['url']) : '';

            $block->update([
                'body' => $payload['body'] ?? '',
                'url' => $url !== '' ? $url : null,
                'sort_order' => (int) ($payload['sort_order'] ?? $block->sort_order),
                'styles' => $this->stylesFromPayload($payload),
            ]);
        }

        return redirect()
            ->route('admin.content-blocks.pages.edit', $group)
            ->with('success', self::pages()[$group]['title'].' content saved.');
    }

    public function edit(ContentBlock $content_block): RedirectResponse
    {
        return redirect()->route('admin.content-blocks.pages.edit', [
            'group' => $content_block->group,
            'focus' => $content_block->key,
        ]);
    }

    public function update(Request $request, ContentBlock $content_block): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string'],
            'url' => ['nullable', 'string', 'max:500'],
            'font_size' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:40'],
            'background_color' => ['nullable', 'string', 'max:40'],
            'font_weight' => ['nullable', 'string', 'max:40'],
            'letter_spacing' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $url = isset($data['url']) ? trim((string) $data['url']) : '';

        $content_block->update([
            'label' => $data['label'],
            'body' => $data['body'] ?? '',
            'url' => $url !== '' ? $url : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'styles' => $this->stylesFromPayload($data),
        ]);

        return redirect()
            ->route('admin.content-blocks.pages.edit', $content_block->group)
            ->with('success', 'Content block updated.');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function stylesFromPayload(array $payload): array
    {
        return array_filter([
            'fontSize' => isset($payload['font_size']) ? (string) $payload['font_size'] : null,
            'color' => isset($payload['color']) ? (string) $payload['color'] : null,
            'backgroundColor' => isset($payload['background_color']) ? (string) $payload['background_color'] : null,
            'fontWeight' => isset($payload['font_weight']) ? (string) $payload['font_weight'] : null,
            'letterSpacing' => isset($payload['letter_spacing']) ? (string) $payload['letter_spacing'] : null,
        ], fn ($v) => is_string($v) && trim($v) !== '');
    }

    /** @return list<string> */
    private function fontSizes(): array
    {
        return ['11px', '12px', '0.75rem', '0.875rem', '1rem', '1.125rem', '1.25rem', '1.5rem', '2rem', '2.25rem', '3rem', '3.5rem'];
    }
}
