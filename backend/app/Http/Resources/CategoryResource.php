<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Category */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'parent_id' => $this->parent_id,
            'sort_order' => $this->sort_order,
            'show_in_footer' => (bool) $this->show_in_footer,
            'show_in_series' => (bool) $this->show_in_series,
            'children' => CategoryResource::collection($this->whenLoaded('children')),
        ];
    }
}
