<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $announcement = Banner::query()->active()->placement('announcement')->first();
        $hero = Banner::query()->active()->placement('hero')->first();
        $secondary = Banner::query()->active()->placement('home_secondary')->first();

        $featured = Product::query()
            ->with(['brand', 'primaryImage', 'images', 'category'])
            ->active()
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        if ($featured->isEmpty()) {
            $featured = Product::query()
                ->with(['brand', 'primaryImage', 'images', 'category'])
                ->active()
                ->latest()
                ->take(8)
                ->get();
        }

        return view('storefront.home', compact('announcement', 'hero', 'secondary', 'featured'));
    }
}
