<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $category = $this->whenLoaded('category') ? $this->category : null;
        $division = $category?->relationLoaded('parent') ? $category->parent : $category?->parent;
        $gender = $division?->relationLoaded('parent') ? $division->parent : $division?->parent;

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
            'tag' => $this->tag,
            'color_name' => $this->color_name,
            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
            'accent_color' => $this->accent_color,
            'sizes' => $this->sizes ?? [],
            'stock' => $this->stock,
            'drop_label' => $this->drop_label,
            'series_label' => $this->series_label,
            'is_featured' => (bool) $this->is_featured,
            'image_url' => $this->mainImageUrl(),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'division' => $division ? [
                    'id' => $division->id,
                    'name' => $division->name,
                    'slug' => $division->slug,
                ] : null,
                'gender' => $gender ? [
                    'id' => $gender->id,
                    'name' => $gender->name,
                    'slug' => $gender->slug,
                ] : null,
            ] : null,
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            // Compat fields for the Next.js front catalog shape
            'gender' => $gender?->name,
            'division' => $division?->name,
            'subcategory' => $category?->name,
            'availableSizes' => $this->sizes ?? [],
            'fabricDetails' => $this->fabric_details,
            'colorName' => $this->color_name,
            'primaryColor' => $this->primary_color,
            'secondaryColor' => $this->secondary_color,
            'accentColor' => $this->accent_color,
            'dropId' => $this->drop_label,
            'seriesId' => $this->series_label,
        ];
    }
}
