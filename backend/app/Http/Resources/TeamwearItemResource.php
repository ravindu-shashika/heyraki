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
