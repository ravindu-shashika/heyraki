<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class TeamwearItem extends Model
{
    protected $fillable = [
        'school_id',
        'teamwear_category_id',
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
        'size_chart',
        'lead_time_days',
        'sort_order',
        'is_active',
        'show_on_catalog',
        'show_on_teamwear',
        'show_price',
        'show_preorder',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'min_quantity' => 'integer',
            'available_sizes' => 'array',
            'color_options' => 'array',
            'size_chart' => 'array',
            'lead_time_days' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'show_on_catalog' => 'boolean',
            'show_on_teamwear' => 'boolean',
            'show_price' => 'boolean',
            'show_preorder' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teamwearCategory(): BelongsTo
    {
        return $this->belongsTo(TeamwearCategory::class, 'teamwear_category_id');
    }

    public function preorders(): HasMany
    {
        return $this->hasMany(TeamwearPreorder::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TeamwearItemImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        if ($this->relationLoaded('images')) {
            $primary = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
            if ($primary) {
                return $primary->url();
            }
        } else {
            $primary = $this->images()->where('is_primary', true)->first()
                ?? $this->images()->first();
            if ($primary) {
                return $primary->url();
            }
        }

        return $this->image_path ? url(Storage::disk('public')->url($this->image_path)) : null;
    }

    /**
     * @return list<array{id:int,url:string,is_primary:bool,sort_order:int}>
     */
    public function imagesPayload(): array
    {
        $images = $this->relationLoaded('images')
            ? $this->images
            : $this->images()->get();

        if ($images->isEmpty() && $this->image_path) {
            return [[
                'id' => 0,
                'url' => url(Storage::disk('public')->url($this->image_path)),
                'is_primary' => true,
                'sort_order' => 0,
            ]];
        }

        return $images->map(fn (TeamwearItemImage $image) => [
            'id' => $image->id,
            'url' => $image->url(),
            'is_primary' => (bool) $image->is_primary,
            'sort_order' => (int) $image->sort_order,
        ])->values()->all();
    }

    public function formattedBasePrice(): ?string
    {
        if ($this->base_price === null) {
            return null;
        }

        return 'Rs. '.number_format((float) $this->base_price, 2);
    }
}
