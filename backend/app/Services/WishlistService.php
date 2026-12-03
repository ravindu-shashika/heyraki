<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class WishlistService
{
    private const SESSION_KEY = 'wishlist';

    public function ids(): array
    {
        return array_values(array_unique(Session::get(self::SESSION_KEY, [])));
    }

    public function products(): Collection
    {
        $ids = $this->ids();

        if ($ids === []) {
            return collect();
        }

        return Product::with(['primaryImage', 'brand', 'images'])
            ->active()
            ->whereIn('id', $ids)
            ->get();
    }

    public function contains(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }

    public function toggle(int $productId): bool
    {
        $ids = $this->ids();

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($id) => $id !== $productId));
            Session::put(self::SESSION_KEY, $ids);

            return false;
        }

        $ids[] = $productId;
        Session::put(self::SESSION_KEY, $ids);

        return true;
    }

    public function count(): int
    {
        return count($this->ids());
    }
}
