<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberToken extends Model
{
    protected $fillable = [
        'member_id',
        'token',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public static function findByPlainToken(?string $plain): ?self
    {
        if (! is_string($plain) || $plain === '') {
            return null;
        }

        return static::query()
            ->where('token', hash('sha256', $plain))
            ->with('member')
            ->first();
    }
}
