<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class School extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function teamwearItems(): HasMany
    {
        return $this->hasMany(TeamwearItem::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? url(Storage::disk('public')->url($this->logo_path)) : null;
    }
}
