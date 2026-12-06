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
        'custom_collect_fields',
        'share_token',
        'status',
        'delivery_date',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'collect_fields' => 'array',
            'custom_collect_fields' => 'array',
            'delivery_date' => 'date',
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
     * Normalize a custom field key from label or raw input.
     */
    public static function normalizeCustomFieldKey(string $raw): string
    {
        $key = Str::lower(trim($raw));
        $key = preg_replace('/[^a-z0-9_]+/', '_', $key) ?? '';
        $key = trim($key, '_');
        if ($key === '' || ! preg_match('/^[a-z]/', $key)) {
            $key = 'f_'.$key;
        }

        return Str::limit($key, 40, '');
    }

    /**
     * @param  list<string>|null  $keys
     * @param  array<string, string>|null  $customLabels
     * @return list<string>
     */
    public static function sanitizeCollectFields(?array $keys, ?array $customLabels = null): array
    {
        $customKeys = array_keys($customLabels ?? []);
        $allowed = array_values(array_unique([
            ...self::allowedCollectFieldKeys(),
            ...$customKeys,
        ]));

        $clean = collect($keys ?? [])
            ->filter(fn ($key) => is_string($key) && in_array($key, $allowed, true))
            ->unique()
            ->values()
            ->all();

        return $clean !== [] ? $clean : ['size'];
    }

    /**
     * @return array<string, string>
     */
    public function customCollectFieldMap(): array
    {
        $map = $this->custom_collect_fields ?? [];
        if (! is_array($map)) {
            return [];
        }

        $clean = [];
        foreach ($map as $key => $label) {
            if (! is_string($key) || ! is_string($label)) {
                continue;
            }
            $normalized = self::normalizeCustomFieldKey($key);
            if ($normalized === '' || isset(self::COLLECT_FIELD_CATALOG[$normalized])) {
                continue;
            }
            $label = trim($label);
            if ($label === '') {
                continue;
            }
            $clean[$normalized] = Str::limit($label, 80, '');
        }

        return $clean;
    }

    /**
     * @return list<string>
     */
    public function sanitizedCollectFieldKeys(): array
    {
        return self::sanitizeCollectFields($this->collect_fields, $this->customCollectFieldMap());
    }

    public function labelForCollectKey(string $key): string
    {
        if (isset(self::COLLECT_FIELD_CATALOG[$key])) {
            return self::COLLECT_FIELD_CATALOG[$key];
        }

        $custom = $this->customCollectFieldMap();

        return $custom[$key] ?? $key;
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
        return collect($this->sanitizedCollectFieldKeys())
            ->map(fn ($key) => [
                'key' => $key,
                'label' => $this->labelForCollectKey($key),
            ])
            ->values()
            ->all();
    }
}
