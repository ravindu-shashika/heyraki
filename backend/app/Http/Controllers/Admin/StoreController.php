<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index(): View
    {
        $stores = Store::query()
            ->orderByDesc('is_online')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.stores.index', compact('stores'));
    }

    public function create(): View
    {
        return view('admin.stores.form', [
            'store' => new Store([
                'is_active' => true,
                'is_online' => false,
                'sort_order' => 0,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        Store::query()->create($data);

        return redirect()->route('admin.stores.index')->with('success', 'Store created.');
    }

    public function edit(Store $store): View
    {
        return view('admin.stores.form', compact('store'));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        $data = $this->validated($request, $store);

        if ($store->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $store->id);
        }

        $store->update($data);

        return redirect()->route('admin.stores.index')->with('success', 'Store updated.');
    }

    public function destroy(Store $store): RedirectResponse
    {
        if ($store->is_online) {
            return back()->with('error', 'Cannot delete the Online Warehouse store.');
        }

        if ($store->productStocks()->exists()) {
            return back()->with('error', 'Remove product stock from this store first.');
        }

        $store->delete();

        return redirect()->route('admin.stores.index')->with('success', 'Store deleted.');
    }

    private function validated(Request $request, ?Store $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_online' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['is_online'] = $request->boolean('is_online');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($data['is_online']) {
            $otherOnline = Store::query()
                ->online()
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists();

            if ($otherOnline) {
                throw ValidationException::withMessages([
                    'is_online' => 'Only one Online Warehouse store is allowed.',
                ]);
            }
        } elseif ($existing?->is_online) {
            throw ValidationException::withMessages([
                'is_online' => 'Keep at least one Online Warehouse store marked as online.',
            ]);
        }

        return $data;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (
            Store::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
