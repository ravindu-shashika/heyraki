<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function items(): Collection
    {
        $raw = collect(Session::get(self::SESSION_KEY, []));

        if ($raw->isEmpty()) {
            return collect();
        }

        $products = Product::with(['primaryImage', 'brand', 'images'])
            ->whereIn('id', $raw->pluck('product_id'))
            ->get()
            ->keyBy('id');

        return $raw->map(function (array $item) use ($products) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                return null;
            }

            $quantity = (int) $item['quantity'];
            $unitPrice = (float) $product->price;

            return [
                'product' => $product,
                'product_id' => $product->id,
                'size' => $item['size'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $quantity,
            ];
        })->filter()->values();
    }

    public function count(): int
    {
        return collect(Session::get(self::SESSION_KEY, []))->sum('quantity');
    }

    public function subtotal(): float
    {
        return (float) $this->items()->sum('line_total');
    }

    public function add(Product $product, string $size, int $quantity = 1): void
    {
        $cart = collect(Session::get(self::SESSION_KEY, []));
        $key = $this->lineKey($product->id, $size);
        $existing = $cart->firstWhere(fn ($row) => $this->lineKey($row['product_id'], $row['size']) === $key);

        if ($existing) {
            $cart = $cart->map(function ($row) use ($key, $quantity) {
                if ($this->lineKey($row['product_id'], $row['size']) === $key) {
                    $row['quantity'] = min(10, (int) $row['quantity'] + $quantity);
                }

                return $row;
            });
        } else {
            $cart->push([
                'product_id' => $product->id,
                'size' => $size,
                'quantity' => min(10, max(1, $quantity)),
            ]);
        }

        Session::put(self::SESSION_KEY, $cart->values()->all());
    }

    public function update(int $productId, string $size, int $quantity): void
    {
        $quantity = max(0, min(10, $quantity));
        $cart = collect(Session::get(self::SESSION_KEY, []));

        if ($quantity === 0) {
            $cart = $cart->reject(fn ($row) => $this->lineKey($row['product_id'], $row['size']) === $this->lineKey($productId, $size));
        } else {
            $cart = $cart->map(function ($row) use ($productId, $size, $quantity) {
                if ($this->lineKey($row['product_id'], $row['size']) === $this->lineKey($productId, $size)) {
                    $row['quantity'] = $quantity;
                }

                return $row;
            });
        }

        Session::put(self::SESSION_KEY, $cart->values()->all());
    }

    public function remove(int $productId, string $size): void
    {
        $this->update($productId, $size, 0);
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    private function lineKey(int $productId, string $size): string
    {
        return $productId.'|'.$size;
    }
}
