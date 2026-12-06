<?php

namespace App\Http\Resources;

use App\Models\TeamwearItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeamwearItem */
class TeamwearItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $school = $this->relationLoaded('school') ? $this->school : $this->school()->first();
        $category = $this->relationLoaded('teamwearCategory')
            ? $this->teamwearCategory
            : $this->teamwearCategory()->with('parent')->first();
        $parent = $category?->relationLoaded('parent') ? $category->parent : $category?->parent;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
            'images' => $this->imagesPayload(),
            'fabric_details' => $this->fabric_details,
            'gsm' => $this->gsm,
            'fit' => $this->fit,
            'base_price' => $this->base_price !== null ? (float) $this->base_price : null,
            'formatted_base_price' => $this->formattedBasePrice(),
            'min_quantity' => (int) $this->min_quantity,
            'available_sizes' => $this->available_sizes ?? [],
            'color_options' => $this->color_options ?? [],
            'size_chart' => $this->size_chart,
            'lead_time_days' => $this->lead_time_days,
            'sort_order' => (int) $this->sort_order,
            'show_on_catalog' => (bool) $this->show_on_catalog,
            'show_on_teamwear' => (bool) $this->show_on_teamwear,
            'show_price' => (bool) ($this->show_price ?? true),
            'show_preorder' => (bool) ($this->show_preorder ?? true),
            'teamwear_category_id' => $this->teamwear_category_id,
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent' => $parent ? [
                    'id' => $parent->id,
                    'name' => $parent->name,
                    'slug' => $parent->slug,
                ] : null,
            ] : null,
            'parent_category' => $parent?->name,
            'subcategory' => $category?->name,
            'school_id' => $this->school_id,
            'school' => $school ? [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'logo_url' => $school->logoUrl(),
            ] : null,
        ];
    }
}
