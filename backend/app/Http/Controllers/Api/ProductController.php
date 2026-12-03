<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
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

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($genderSlug = $request->string('gender')->toString()) {
            $gender = Category::query()->where('type', 'gender')
                ->where(function ($q) use ($genderSlug) {
                    $q->where('slug', $genderSlug)->orWhere('name', $genderSlug);
                })
                ->first();

            if ($gender) {
                $divisionIds = $gender->children()->pluck('id');
                $subIds = Category::query()->whereIn('parent_id', $divisionIds)->pluck('id');
                $query->whereIn('category_id', $subIds);
            }
        }

        if ($divisionSlug = $request->string('division')->toString()) {
            $division = Category::query()->where('type', 'division')
                ->where(function ($q) use ($divisionSlug) {
                    $q->where('slug', $divisionSlug)->orWhere('name', $divisionSlug);
                })
                ->first();

            if ($division) {
                $query->whereIn('category_id', $division->children()->pluck('id'));
            }
        }

        if ($subSlug = $request->string('subcategory')->toString()) {
            $sub = Category::query()->where('type', 'subcategory')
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

        if ($request->boolean('paginate', true) && $request->has('page')) {
            return ProductResource::collection($query->paginate($request->integer('per_page', 16)));
        }

        return ProductResource::collection($query->get());
    }

    public function show(string $slug): ProductResource
    {
        $product = Product::query()
            ->with(['brand', 'images', 'category.parent.parent'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
