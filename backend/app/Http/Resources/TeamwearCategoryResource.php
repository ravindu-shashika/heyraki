<?php

namespace App\Http\Resources;

use App\Models\TeamwearCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeamwearCategory */
class TeamwearCategoryResource extends JsonResource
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
            'children' => TeamwearCategoryResource::collection($this->whenLoaded('children')),
        ];
    }
}
