<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamwearCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamwearSubcategoryController extends Controller
{
    public function index(): View
    {
        $subcategories = TeamwearCategory::query()
            ->with('parent')
            ->where('type', 'subcategory')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.teamwear-subcategories.index', compact('subcategories'));
    }

    public function create(Request $request): View
    {
        return view('admin.teamwear-subcategories.form', [
            'subcategory' => new TeamwearCategory([
                'type' => 'subcategory',
                'parent_id' => $request->integer('parent_id') ?: null,
                'is_active' => true,
            ]),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['type'] = 'subcategory';
        $data['slug'] = $this->uniqueSlug($data['name'], $data['parent_id']);

        TeamwearCategory::query()->create($data);

        return redirect()->route('admin.teamwear-subcategories.index')->with('success', 'Teamwear subcategory created.');
    }

    public function edit(TeamwearCategory $teamwear_subcategory): View
    {
        abort_unless($teamwear_subcategory->type === 'subcategory', 404);

        return view('admin.teamwear-subcategories.form', [
            'subcategory' => $teamwear_subcategory,
            'categories' => $this->categoryOptions($teamwear_subcategory->id),
        ]);
    }

    public function update(Request $request, TeamwearCategory $teamwear_subcategory): RedirectResponse
    {
        abort_unless($teamwear_subcategory->type === 'subcategory', 404);

        $data = $this->validated($request);
        $data['type'] = 'subcategory';

        if (
            $teamwear_subcategory->name !== $data['name']
            || (int) $teamwear_subcategory->parent_id !== (int) $data['parent_id']
        ) {
            $data['slug'] = $this->uniqueSlug($data['name'], $data['parent_id'], $teamwear_subcategory->id);
        }

        $teamwear_subcategory->update($data);

        return redirect()->route('admin.teamwear-subcategories.index')->with('success', 'Teamwear subcategory updated.');
    }

    public function destroy(TeamwearCategory $teamwear_subcategory): RedirectResponse
    {
        abort_unless($teamwear_subcategory->type === 'subcategory', 404);

        if ($teamwear_subcategory->items()->exists()) {
            return back()->with('error', 'Remove teamwear items from this subcategory first.');
        }

        $teamwear_subcategory->delete();

        return redirect()->route('admin.teamwear-subcategories.index')->with('success', 'Teamwear subcategory deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['required', 'exists:teamwear_categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $parent = TeamwearCategory::query()->find($data['parent_id']);
        if ($parent?->type !== 'category') {
            throw ValidationException::withMessages([
                'parent_id' => 'Select a teamwear category for this subcategory.',
            ]);
        }

        return $data;
    }

    private function categoryOptions(?int $ignoreId = null)
    {
        return TeamwearCategory::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function uniqueSlug(string $name, int $parentId, ?int $ignoreId = null): string
    {
        $base = Str::slug($parentId.'-tw-subcategory-'.$name);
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
