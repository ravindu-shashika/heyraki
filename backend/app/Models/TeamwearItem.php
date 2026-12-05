<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TeamwearItem extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'summary',
        'description',
        'image_path',
        'fabric_details',
        'gsm',
        'fit',
        'base_price',
        'min_quantity',
        'available_sizes',
        'color_options',
        'lead_time_days',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'min_quantity' => 'integer',
            'available_sizes' => 'array',
            'color_options' => 'array',
            'lead_time_days' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? url(Storage::disk('public')->url($this->image_path)) : null;
    }

    public function formattedBasePrice(): ?string
    {
        if ($this->base_price === null) {
            return null;
        }

        return 'Rs. '.number_format((float) $this->base_price, 2);
    }
}
