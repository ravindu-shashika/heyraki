<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductStoreStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $subcategory = $this->whenLoaded('category') ? $this->category : null;
        $parentCategory = $subcategory?->relationLoaded('parent')
            ? $subcategory->parent
            : $subcategory?->parent;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => (float) $this->price,
            'formatted_price' => $this->formattedPrice(),
            'description' => $this->description,
            'fabric_details' => $this->fabric_details,
            'gsm' => $this->gsm,
            'fit' => $this->fit,
            'tag' => $this->tag?->name,
            'color_name' => $this->color_name,
            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
            'accent_color' => $this->accent_color,
            'sizes' => array_keys($this->sortedSizeStocks($this->normalizedSizeStocks())),
            'size_stocks' => $this->sortedSizeStocks($this->normalizedSizeStocks()),
            'online_size_stocks' => $this->sortedSizeStocks($this->onlineSizeStocks()),
            'size_chart' => $this->size_chart,
            'store_stocks' => $this->storeStockPayload(),
            'stock' => $this->totalStock(),
            'drop_label' => $this->drop_label,
            'series_label' => $this->series_label,
            'is_featured' => (bool) $this->is_featured,
            'image_url' => $this->mainImageUrl(),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'category' => $subcategory ? [
                'id' => $subcategory->id,
                'name' => $subcategory->name,
                'slug' => $subcategory->slug,
                'parent' => $parentCategory ? [
                    'id' => $parentCategory->id,
                    'name' => $parentCategory->name,
                    'slug' => $parentCategory->slug,
                ] : null,
            ] : null,
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            // Compat fields for the Next.js front catalog shape
            'parent_category' => $parentCategory?->name,
            'subcategory' => $subcategory?->name,
            'availableSizes' => array_values(array_keys(array_filter(
                $this->sortedSizeStocks($this->onlineSizeStocks()),
                fn (int $qty) => $qty > 0
            ))),
            'fabricDetails' => $this->fabric_details,
            'colorName' => $this->color_name,
            'primaryColor' => $this->primary_color,
            'secondaryColor' => $this->secondary_color,
            'accentColor' => $this->accent_color,
            'dropId' => $this->drop_label,
            'seriesId' => $this->series_label,
        ];
    }

    /**
     * @param  array<string, int>  $stocks
     * @return array<string, int>
     */
    private function sortedSizeStocks(array $stocks): array
    {
        $order = ['XS', 'S', 'M', 'L', 'XL', '2XL'];
        uksort($stocks, function (string $a, string $b) use ($order) {
            $ai = array_search($a, $order, true);
            $bi = array_search($b, $order, true);
            $ai = $ai === false ? 99 : $ai;
            $bi = $bi === false ? 99 : $bi;

            return $ai <=> $bi;
        });

        return $stocks;
    }

    /**
     * @return list<array{store_id:int,store_name:string,city:?string,address:?string,is_online:bool,sizes:array<string,int>}>
     */
    private function storeStockPayload(): array
    {
        $rows = $this->relationLoaded('storeStocks')
            ? $this->storeStocks
            : $this->storeStocks()->with('store')->get();

        if ($this->relationLoaded('storeStocks') && $rows->isNotEmpty() && ! $rows->first()->relationLoaded('store')) {
            $rows->load('store');
        }

        $grouped = [];
        foreach ($rows as $row) {
            /** @var ProductStoreStock $row */
            $store = $row->store;
            if (! $store || ! $store->is_active) {
                continue;
            }
            $id = $store->id;
            if (! isset($grouped[$id])) {
                $grouped[$id] = [
                    'store_id' => $store->id,
                    'store_name' => $store->name,
                    'city' => $store->city,
                    'address' => $store->address,
                    'is_online' => (bool) $store->is_online,
                    'sizes' => [],
                ];
            }
            $grouped[$id]['sizes'][$row->size] = (int) $row->quantity;
        }

        usort($grouped, function (array $a, array $b) {
            if ($a['is_online'] !== $b['is_online']) {
                return $a['is_online'] ? -1 : 1;
            }

            return strcmp($a['store_name'], $b['store_name']);
        });

        return array_values($grouped);
    }
}
