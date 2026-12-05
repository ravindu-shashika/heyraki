<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TeamwearPreorder extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_FULFILLED = 'fulfilled';

    /** @var array<string, string> */
    public const COLLECT_FIELD_CATALOG = [
        'size' => 'Size',
        'color' => 'Color',
        'color_size' => 'Color size',
        'hand_size' => 'Hand size',
        'chest' => 'Chest',
        'waist' => 'Waist',
        'height' => 'Height',
        'notes' => 'Member notes',
    ];

    protected $fillable = [
        'teamwear_item_id',
        'organizer_name',
        'organizer_phone',
        'event_name',
        'notes',
        'color',
        'quantity',
        'collect_fields',
        'share_token',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'collect_fields' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TeamwearPreorder $preorder) {
            if (! $preorder->share_token) {
                $preorder->share_token = static::generateToken();
            }
            if ($preorder->collect_fields === null) {
                $preorder->collect_fields = ['size'];
            }
            if (! $preorder->status) {
                $preorder->status = self::STATUS_OPEN;
            }
        });
    }

    public static function generateToken(): string
    {
        return Str::random(48);
    }

    /** @return list<string> */
    public static function allowedCollectFieldKeys(): array
    {
        return array_keys(self::COLLECT_FIELD_CATALOG);
    }

    /**
     * @param  list<string>|null  $keys
     * @return list<string>
     */
    public static function sanitizeCollectFields(?array $keys): array
    {
        $allowed = self::allowedCollectFieldKeys();
        $clean = collect($keys ?? [])
            ->filter(fn ($key) => is_string($key) && in_array($key, $allowed, true))
            ->unique()
            ->values()
            ->all();

        return $clean !== [] ? $clean : ['size'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(TeamwearItem::class, 'teamwear_item_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamwearPreorderMember::class);
    }

    public function membersCount(): int
    {
        if ($this->relationLoaded('members')) {
            return $this->members->count();
        }

        return $this->members()->count();
    }

    public function slotsRemaining(): int
    {
        return max(0, (int) $this->quantity - $this->membersCount());
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function acceptMembers(): bool
    {
        return $this->isOpen() && $this->slotsRemaining() > 0;
    }

    public function sharePath(): string
    {
        return '/teamwear/join?t='.$this->share_token;
    }

    public function shareUrl(): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');

        return $base.$this->sharePath();
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public function collectFieldsWithLabels(): array
    {
        return collect($this->collect_fields ?? [])
            ->filter(fn ($key) => isset(self::COLLECT_FIELD_CATALOG[$key]))
            ->map(fn ($key) => [
                'key' => $key,
                'label' => self::COLLECT_FIELD_CATALOG[$key],
            ])
            ->values()
            ->all();
    }
}
