<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeamwearCategory extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'type',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TeamwearItem::class, 'teamwear_category_id');
    }

    public function rootCategory(): ?self
    {
        if ($this->type === 'category') {
            return $this;
        }

        if ($this->type === 'subcategory') {
            return $this->parent;
        }

        return null;
    }
}
