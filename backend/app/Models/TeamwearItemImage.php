<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TeamwearItemImage extends Model
{
    protected $fillable = [
        'teamwear_item_id',
        'path',
        'is_primary',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(TeamwearItem::class, 'teamwear_item_id');
    }

    public function url(): string
    {
        return url(Storage::disk('public')->url($this->path));
    }
}
