<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Member extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'whatsapp',
        'address',
        'city',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(MemberToken::class);
    }

    public function issueToken(): string
    {
        $plain = Str::random(64);

        $this->tokens()->create([
            'token' => hash('sha256', $plain),
            'last_used_at' => now(),
        ]);

        return $plain;
    }

    public function verifyPassword(string $password): bool
    {
        return Hash::check($password, $this->password);
    }

    public function backfillOrdersByEmail(): int
    {
        return Order::query()
            ->whereNull('member_id')
            ->where('customer_email', $this->email)
            ->update(['member_id' => $this->id]);
    }
}
