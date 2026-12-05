<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamwearItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamwearController extends Controller
{
    public function index(): View
    {
        $items = TeamwearItem::query()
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
                'min_quantity' => 10,
                'available_sizes' => ['S', 'M', 'L', 'XL'],
                'color_options' => [],
                'sort_order' => 0,
            ]),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('teamwear', 'public');
        }

        TeamwearItem::query()->create($data);

        return redirect()->route('admin.teamwear.index')->with('success', 'Teamwear item created.');
    }

    public function edit(TeamwearItem $teamwear): View
    {
        return view('admin.teamwear.form', [
            'item' => $teamwear,
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
        ]);
    }

    public function update(Request $request, TeamwearItem $teamwear): RedirectResponse
    {
        $data = $this->validated($request);

        if ($teamwear->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $teamwear->id);
        }

        if ($request->hasFile('image')) {
            if ($teamwear->image_path) {
                Storage::disk('public')->delete($teamwear->image_path);
            }
            $data['image_path'] = $request->file('image')->store('teamwear', 'public');
        }

        $teamwear->update($data);

        return redirect()->route('admin.teamwear.index')->with('success', 'Teamwear item updated.');
    }

    public function destroy(TeamwearItem $teamwear): RedirectResponse
    {
        if ($teamwear->image_path) {
            Storage::disk('public')->delete($teamwear->image_path);
        }

        $teamwear->delete();

        return redirect()->route('admin.teamwear.index')->with('success', 'Teamwear item deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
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
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['min_quantity'] = $data['min_quantity'] ?? 10;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['available_sizes'] = array_values($data['available_sizes'] ?? []);

        $colors = collect(preg_split('/[\n,]+/', (string) ($data['color_options_text'] ?? '')))
            ->map(fn ($c) => trim($c))
            ->filter()
            ->values()
            ->all();
        $data['color_options'] = $colors;
        unset($data['color_options_text'], $data['image']);

        return $data;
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
