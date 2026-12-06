<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamwearCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamwearCategoryController extends Controller
{
    public function index(): View
    {
        $categories = TeamwearCategory::query()
            ->where('type', 'category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.teamwear-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.teamwear-categories.form', [
            'category' => new TeamwearCategory([
                'type' => 'category',
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['type'] = 'category';
        $data['parent_id'] = null;
        $data['slug'] = $this->uniqueSlug($data['name']);

        TeamwearCategory::query()->create($data);

        return redirect()->route('admin.teamwear-categories.index')->with('success', 'Teamwear category created.');
    }

    public function edit(TeamwearCategory $teamwear_category): View|RedirectResponse
    {
        if ($teamwear_category->type === 'subcategory') {
            return redirect()->route('admin.teamwear-subcategories.edit', $teamwear_category);
        }

        abort_unless($teamwear_category->type === 'category', 404);

        return view('admin.teamwear-categories.form', [
            'category' => $teamwear_category,
        ]);
    }

    public function update(Request $request, TeamwearCategory $teamwear_category): RedirectResponse
    {
        if ($teamwear_category->type === 'subcategory') {
            return redirect()->route('admin.teamwear-subcategories.edit', $teamwear_category);
        }

        abort_unless($teamwear_category->type === 'category', 404);

        $data = $this->validated($request);
        $data['type'] = 'category';
        $data['parent_id'] = null;

        if ($teamwear_category->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $teamwear_category->id);
        }

        $teamwear_category->update($data);

        return redirect()->route('admin.teamwear-categories.index')->with('success', 'Teamwear category updated.');
    }

    public function destroy(TeamwearCategory $teamwear_category): RedirectResponse
    {
        if ($teamwear_category->type === 'subcategory') {
            return redirect()->route('admin.teamwear-subcategories.index')
                ->with('error', 'Manage subcategories from the Teamwear Subcategories menu.');
        }

        abort_unless($teamwear_category->type === 'category', 404);

        if ($teamwear_category->children()->exists() || $teamwear_category->items()->exists()) {
            return back()->with('error', 'Remove child subcategories and teamwear items first.');
        }

        $teamwear_category->delete();

        return redirect()->route('admin.teamwear-categories.index')->with('success', 'Teamwear category deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug('tw-category-'.$name);
        $slug = $base;
        $i = 1;

        while (
            TeamwearCategory::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
