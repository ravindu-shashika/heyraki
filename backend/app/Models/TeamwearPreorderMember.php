<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamwearPreorderMember extends Model
{
    protected $fillable = [
        'teamwear_preorder_id',
        'name',
        'phone',
        'answers',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
        ];
    }

    public function preorder(): BelongsTo
    {
        return $this->belongsTo(TeamwearPreorder::class, 'teamwear_preorder_id');
    }
}
