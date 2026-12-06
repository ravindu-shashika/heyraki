<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\TeamwearCategory;
use App\Models\TeamwearItem;
use App\Models\TeamwearItemImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamwearController extends Controller
{
    public function index(): View
    {
        $items = TeamwearItem::query()
            ->with(['school', 'images'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.teamwear.index', compact('items'));
    }

    public function create(): View
    {
        return view('admin.teamwear.form', [
            'item' => new TeamwearItem([
                'is_active' => true,
                'show_on_catalog' => false,
                'show_on_teamwear' => true,
                'show_price' => true,
                'show_preorder' => true,
                'min_quantity' => 10,
                'available_sizes' => ['S', 'M', 'L', 'XL'],
                'color_options' => [],
                'sort_order' => 0,
            ]),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
            'schools' => School::query()->orderBy('sort_order')->orderBy('name')->get(),
            'categoryTree' => $this->categoryTree(),
            'selectedCategoryPath' => $this->categoryPath(old('teamwear_category_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        $item = TeamwearItem::query()->create($data);
        $this->syncImages($request, $item);

        return redirect()->route('admin.teamwear.index')->with('success', 'Teamwear item created.');
    }

    public function edit(TeamwearItem $teamwear): View
    {
        $teamwear->load('images');

        return view('admin.teamwear.form', [
            'item' => $teamwear,
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
            'schools' => School::query()->orderBy('sort_order')->orderBy('name')->get(),
            'categoryTree' => $this->categoryTree(),
            'selectedCategoryPath' => $this->categoryPath(old('teamwear_category_id', $teamwear->teamwear_category_id)),
        ]);
    }

    public function update(Request $request, TeamwearItem $teamwear): RedirectResponse
    {
        $data = $this->validated($request);

        if ($teamwear->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $teamwear->id);
        }

        $teamwear->update($data);
        $this->syncImages($request, $teamwear);

        return redirect()->route('admin.teamwear.index')->with('success', 'Teamwear item updated.');
    }

    public function destroy(TeamwearItem $teamwear): RedirectResponse
    {
        foreach ($teamwear->images as $image) {
            Storage::disk('public')->delete($image->path);
        }
        if ($teamwear->image_path) {
            Storage::disk('public')->delete($teamwear->image_path);
        }

        $teamwear->delete();

        return redirect()->route('admin.teamwear.index')->with('success', 'Teamwear item deleted.');
    }

    public function destroyImage(TeamwearItem $teamwear, TeamwearItemImage $image): RedirectResponse
    {
        if ($image->teamwear_item_id !== $teamwear->id) {
            abort(404);
        }

        Storage::disk('public')->delete($image->path);
        $wasPrimary = $image->is_primary;
        $image->delete();

        if ($wasPrimary) {
            $next = $teamwear->images()->orderBy('sort_order')->first();
            $next?->update(['is_primary' => true]);
            $teamwear->update(['image_path' => $next?->path]);
        } elseif ($teamwear->image_path === $image->path) {
            $teamwear->update(['image_path' => $teamwear->images()->orderBy('sort_order')->value('path')]);
        }

        return back()->with('success', 'Image removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'teamwear_category_id' => ['required', 'exists:teamwear_categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'fabric_details' => ['nullable', 'string', 'max:255'],
            'gsm' => ['nullable', 'string', 'max:50'],
            'fit' => ['nullable', 'string', 'max:100'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'min_quantity' => ['nullable', 'integer', 'min:1'],
            'available_sizes' => ['nullable', 'array'],
            'available_sizes.*' => ['string', 'max:10'],
            'color_options_text' => ['nullable', 'string', 'max:1000'],
            'size_chart_json' => ['nullable', 'string'],
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'show_on_catalog' => ['nullable', 'boolean'],
            'show_on_teamwear' => ['nullable', 'boolean'],
            'show_price' => ['nullable', 'boolean'],
            'show_preorder' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:4096'],
            'primary_image_id' => ['nullable', 'integer'],
        ]);

        $sub = TeamwearCategory::query()->find($data['teamwear_category_id']);
        if ($sub?->type !== 'subcategory') {
            throw ValidationException::withMessages([
                'teamwear_category_id' => 'Select a teamwear subcategory.',
            ]);
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['show_on_catalog'] = $request->boolean('show_on_catalog');
        $data['show_on_teamwear'] = $request->boolean('show_on_teamwear');
        $data['show_price'] = $request->boolean('show_price');
        $data['show_preorder'] = $request->boolean('show_preorder');
        $data['min_quantity'] = $data['min_quantity'] ?? 10;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['school_id'] = $data['school_id'] ?? null;
        $data['available_sizes'] = array_values($data['available_sizes'] ?? []);

        $colors = collect(preg_split('/[\n,]+/', (string) ($data['color_options_text'] ?? '')))
            ->map(fn ($c) => trim($c))
            ->filter()
            ->values()
            ->all();
        $data['color_options'] = $colors;
        $data['size_chart'] = $this->normalizeSizeChart($data['size_chart_json'] ?? null);
        unset(
            $data['color_options_text'],
            $data['size_chart_json'],
            $data['images'],
            $data['primary_image_id']
        );

        return $data;
    }

    private function syncImages(Request $request, TeamwearItem $item): void
    {
        if ($request->filled('primary_image_id')) {
            $item->images()->update(['is_primary' => false]);
            $item->images()
                ->where('id', $request->integer('primary_image_id'))
                ->update(['is_primary' => true]);
        }

        if ($request->hasFile('images')) {
            $sortBase = (int) $item->images()->max('sort_order');
            $uploaded = [];

            foreach ($request->file('images') as $index => $file) {
                $path = $file->store('teamwear', 'public');
                $uploaded[] = TeamwearItemImage::query()->create([
                    'teamwear_item_id' => $item->id,
                    'path' => $path,
                    'is_primary' => false,
                    'sort_order' => $sortBase + $index + 1,
                ]);
            }

            if (! $item->images()->where('is_primary', true)->exists() && $uploaded !== []) {
                $uploaded[0]->update(['is_primary' => true]);
            }
        }

        if (! $item->images()->where('is_primary', true)->exists()) {
            $first = $item->images()->orderBy('sort_order')->first();
            $first?->update(['is_primary' => true]);
        }

        $primary = $item->images()->where('is_primary', true)->first()
            ?? $item->images()->orderBy('sort_order')->first();
        $item->update(['image_path' => $primary?->path]);
    }

    /**
     * @return array{unit: string, measures: list<string>, rows: array<string, array<string, string>>}|null
     */
    private function normalizeSizeChart(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'size_chart_json' => 'Size chart data is invalid JSON.',
            ]);
        }

        $unit = strtolower((string) ($decoded['unit'] ?? 'in'));
        if (! in_array($unit, ['in', 'cm'], true)) {
            $unit = 'in';
        }

        $measures = [];
        foreach (($decoded['measures'] ?? []) as $measure) {
            $label = trim((string) $measure);
            if ($label !== '') {
                $measures[] = $label;
            }
        }
        $measures = array_values(array_unique($measures));

        $rows = [];
        $rawRows = is_array($decoded['rows'] ?? null) ? $decoded['rows'] : [];
        foreach ($rawRows as $size => $values) {
            if (! is_array($values)) {
                continue;
            }
            $row = [];
            foreach ($measures as $measure) {
                $row[$measure] = trim((string) ($values[$measure] ?? ''));
            }
            $rows[(string) $size] = $row;
        }

        if ($measures === [] || $rows === []) {
            return null;
        }

        return [
            'unit' => $unit,
            'measures' => $measures,
            'rows' => $rows,
        ];
    }

    /**
     * @return list<array{id:int,name:string,subcategories:list<array{id:int,name:string}>}>
     */
    private function categoryTree(): array
    {
        return TeamwearCategory::query()
            ->with([
                'children' => fn ($q) => $q->where('type', 'subcategory')
                    ->where('is_active', true)
                    ->orderBy('sort_order'),
            ])
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (TeamwearCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'subcategories' => $category->children->map(fn (TeamwearCategory $sub) => [
                    'id' => $sub->id,
                    'name' => $sub->name,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{category_id:?int,subcategory_id:?int}
     */
    private function categoryPath(mixed $subcategoryId): array
    {
        $path = [
            'category_id' => null,
            'subcategory_id' => null,
        ];

        if (! $subcategoryId) {
            return $path;
        }

        $sub = TeamwearCategory::query()
            ->with('parent')
            ->where('type', 'subcategory')
            ->find($subcategoryId);

        if (! $sub) {
            return $path;
        }

        $path['subcategory_id'] = $sub->id;
        $path['category_id'] = $sub->parent?->id;

        return $path;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (
            TeamwearItem::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
