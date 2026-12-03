<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $genders = Category::query()
            ->with(['children.children'])
            ->where('type', 'gender')
            ->orderBy('sort_order')
            ->get();

        return view('admin.categories.index', compact('genders'));
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['type' => 'subcategory', 'is_active' => true]),
            'parents' => $this->parentOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name'], $data['type'], $data['parent_id'] ?? null);

        Category::query()->create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => $this->parentOptions($category->id),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request);

        if ($category->name !== $data['name'] || $category->type !== $data['type']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $data['type'], $data['parent_id'] ?? null, $category->id);
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists() || $category->products()->exists()) {
            return back()->with('error', 'Remove child categories and products first.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['gender', 'division', 'subcategory'])],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($data['type'] === 'gender') {
            $data['parent_id'] = null;
        }

        return $data;
    }

    private function parentOptions(?int $ignoreId = null)
    {
        return Category::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereIn('type', ['gender', 'division'])
            ->orderBy('type')
            ->orderBy('sort_order')
            ->get();
    }

    private function uniqueSlug(string $name, string $type, ?int $parentId, ?int $ignoreId = null): string
    {
        $base = Str::slug(($parentId ? $parentId.'-' : '').$type.'-'.$name);
        $slug = $base;
        $i = 1;

        while (
            Category::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
