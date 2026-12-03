<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $wishlist) {}

    public function index(): View
    {
        return view('storefront.wishlist', [
            'products' => $this->wishlist->products(),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
        ]);

        Product::query()->active()->findOrFail($data['product_id']);
        $added = $this->wishlist->toggle((int) $data['product_id']);

        return back()->with('success', $added ? 'Saved to favourites.' : 'Removed from favourites.');
    }
}
