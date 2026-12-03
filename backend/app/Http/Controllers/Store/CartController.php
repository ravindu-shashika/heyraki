<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(): View
    {
        return view('storefront.cart', [
            'items' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'size' => ['required', 'string', 'max:10'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $product = Product::query()->active()->findOrFail($data['product_id']);
        $sizes = $product->sizes ?? [];

        if (! in_array($data['size'], $sizes, true)) {
            return back()->with('error', 'Selected size is unavailable.');
        }

        $this->cart->add($product, $data['size'], $data['quantity'] ?? 1);

        return redirect()->route('cart.index')->with('success', $product->name.' added to bag.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'size' => ['required', 'string', 'max:10'],
            'quantity' => ['required', 'integer', 'min:0', 'max:10'],
        ]);

        $this->cart->update((int) $data['product_id'], $data['size'], (int) $data['quantity']);

        return back()->with('success', 'Bag updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'size' => ['required', 'string', 'max:10'],
        ]);

        $this->cart->remove((int) $data['product_id'], $data['size']);

        return back()->with('success', 'Item removed.');
    }
}
