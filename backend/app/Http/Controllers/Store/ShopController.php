<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $genders = Category::query()
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->with(['children' => fn ($c) => $c->where('is_active', true)->orderBy('sort_order')])])
            ->where('type', 'gender')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $query = Product::query()
            ->with(['brand', 'primaryImage', 'images', 'category.parent.parent'])
            ->active();

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('color_name', 'like', "%{$search}%");
            });
        }

        if ($tag = $request->string('tag')->toString()) {
            $query->where('tag', strtoupper($tag));
        }

        if ($size = $request->string('size')->toString()) {
            $query->whereJsonContains('sizes', $size);
        }

        if ($genderSlug = $request->string('gender')->toString()) {
            $gender = Category::query()->where('slug', $genderSlug)->where('type', 'gender')->first();
            if ($gender) {
                $divisionIds = $gender->children()->pluck('id');
                $subIds = Category::query()->whereIn('parent_id', $divisionIds)->pluck('id');
                $query->whereIn('category_id', $subIds);
            }
        }

        if ($divisionSlug = $request->string('division')->toString()) {
            $division = Category::query()->where('slug', $divisionSlug)->where('type', 'division')->first();
            if ($division) {
                $subIds = $division->children()->pluck('id');
                $query->whereIn('category_id', $subIds);
            }
        }

        if ($subSlug = $request->string('subcategory')->toString()) {
            $sub = Category::query()
                ->where('type', 'subcategory')
                ->where(function ($q) use ($subSlug) {
                    $q->where('slug', $subSlug)->orWhere('name', $subSlug);
                })
                ->first();

            if ($sub) {
                $query->where('category_id', $sub->id);
            }
        }

        $sort = $request->string('sort')->toString() ?: 'featured';
        match ($sort) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        $products = $query->paginate(16)->withQueryString();

        return view('storefront.shop', [
            'products' => $products,
            'genders' => $genders,
            'filters' => $request->only(['q', 'gender', 'division', 'subcategory', 'tag', 'size', 'sort']),
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
        ]);
    }
}
