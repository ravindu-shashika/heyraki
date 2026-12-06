<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubcategoryController extends Controller
{
    public function index(): View
    {
        $subcategories = Category::query()
            ->with('parent')
            ->where('type', 'subcategory')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.subcategories.index', compact('subcategories'));
    }

    public function create(Request $request): View
    {
        return view('admin.subcategories.form', [
            'subcategory' => new Category([
                'type' => 'subcategory',
                'parent_id' => $request->integer('parent_id') ?: null,
                'is_active' => true,
                'show_in_footer' => false,
                'show_in_series' => false,
            ]),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['type'] = 'subcategory';
        $data['slug'] = $this->uniqueSlug($data['name'], $data['parent_id']);

        Category::query()->create($data);

        return redirect()->route('admin.subcategories.index')->with('success', 'Subcategory created.');
    }

    public function edit(Category $subcategory): View
    {
        abort_unless($subcategory->type === 'subcategory', 404);

        return view('admin.subcategories.form', [
            'subcategory' => $subcategory,
            'categories' => $this->categoryOptions($subcategory->id),
        ]);
    }

    public function update(Request $request, Category $subcategory): RedirectResponse
    {
        abort_unless($subcategory->type === 'subcategory', 404);

        $data = $this->validated($request);
        $data['type'] = 'subcategory';

        if ($subcategory->name !== $data['name'] || (int) $subcategory->parent_id !== (int) $data['parent_id']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $data['parent_id'], $subcategory->id);
        }

        $subcategory->update($data);

        return redirect()->route('admin.subcategories.index')->with('success', 'Subcategory updated.');
    }

    public function destroy(Category $subcategory): RedirectResponse
    {
        abort_unless($subcategory->type === 'subcategory', 404);

        if ($subcategory->products()->exists()) {
            return back()->with('error', 'Remove products from this subcategory first.');
        }

        $subcategory->delete();

        return redirect()->route('admin.subcategories.index')->with('success', 'Subcategory deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['required', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'show_in_footer' => ['nullable', 'boolean'],
            'show_in_series' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_footer'] = $request->boolean('show_in_footer');
        $data['show_in_series'] = $request->boolean('show_in_series');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $parent = Category::query()->find($data['parent_id']);
        if ($parent?->type !== 'category') {
            throw ValidationException::withMessages([
                'parent_id' => 'Select a category for this subcategory.',
            ]);
        }

        return $data;
    }

    private function categoryOptions(?int $ignoreId = null)
    {
        return Category::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function uniqueSlug(string $name, int $parentId, ?int $ignoreId = null): string
    {
        $base = Str::slug($parentId.'-subcategory-'.$name);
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
