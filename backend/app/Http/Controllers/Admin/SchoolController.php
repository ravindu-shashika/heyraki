<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function index(): View
    {
        return view('admin.schools.index', [
            'schools' => School::query()->orderBy('sort_order')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.schools.form', [
            'school' => new School(['is_active' => true, 'sort_order' => 0]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('schools', 'public');
        }

        School::query()->create($data);

        return redirect()->route('admin.schools.index')->with('success', 'School created.');
    }

    public function edit(School $school): View
    {
        return view('admin.schools.form', compact('school'));
    }

    public function update(Request $request, School $school): RedirectResponse
    {
        $data = $this->validated($request);

        if ($school->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $school->id);
        }

        if ($request->hasFile('logo')) {
            if ($school->logo_path) {
                Storage::disk('public')->delete($school->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('schools', 'public');
        }

        $school->update($data);

        return redirect()->route('admin.schools.index')->with('success', 'School updated.');
    }

    public function destroy(School $school): RedirectResponse
    {
        if ($school->teamwearItems()->exists()) {
            return back()->with('error', 'Cannot delete a school that has teamwear items. Reassign or delete them first.');
        }

        if ($school->logo_path) {
            Storage::disk('public')->delete($school->logo_path);
        }

        $school->delete();

        return redirect()->route('admin.schools.index')->with('success', 'School deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        unset($data['logo']);

        return $data;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (
            School::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
