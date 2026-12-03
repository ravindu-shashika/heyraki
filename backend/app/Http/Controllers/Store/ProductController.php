<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::query()
            ->with(['brand', 'images', 'category.parent.parent'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::query()
            ->with(['brand', 'primaryImage', 'images'])
            ->active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(6)
            ->get();

        $completeTheLook = Product::query()
            ->with(['brand', 'primaryImage', 'images'])
            ->active()
            ->where('brand_id', $product->brand_id)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()
            ->take(3)
            ->get();

        return view('storefront.product', [
            'product' => $product,
            'related' => $related,
            'completeTheLook' => $completeTheLook,
            'allSizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
        ]);
    }
}
