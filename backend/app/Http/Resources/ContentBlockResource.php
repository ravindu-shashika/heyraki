<?php

namespace App\Http\Resources;

use App\Models\ContentBlock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ContentBlock */
class ContentBlockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'label' => $this->label,
            'group' => $this->group,
            'body' => $this->body,
            'url' => $this->url,
            'styles' => $this->normalizedStyles(),
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
