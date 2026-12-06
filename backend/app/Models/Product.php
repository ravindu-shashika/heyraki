<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    protected $fillable = [
        'brand_id',
        'category_id',
        'name',
        'slug',
        'price',
        'description',
        'fabric_details',
        'gsm',
        'fit',
        'tag_id',
        'color_name',
        'primary_color',
        'secondary_color',
        'accent_color',
        'sizes',
        'size_stocks',
        'size_chart',
        'stock',
        'drop_label',
        'series_label',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sizes' => 'array',
            'size_stocks' => 'array',
            'size_chart' => 'array',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $stocks = $product->normalizedSizeStocks();
            $product->size_stocks = $stocks;
            $product->sizes = array_keys($stocks);
            $product->stock = array_sum($stocks);
        });
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function storeStocks(): HasMany
    {
        return $this->hasMany(ProductStoreStock::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, int>
     */
    public function normalizedSizeStocks(): array
    {
        $raw = $this->size_stocks;

        if (! is_array($raw) || $raw === []) {
            $sizes = is_array($this->sizes) ? $this->sizes : [];
            if ($sizes === []) {
                return [];
            }

            $total = (int) ($this->stock ?? 0);
            $count = count($sizes);
            $base = intdiv($total, $count);
            $remainder = $total % $count;
            $out = [];
            foreach (array_values($sizes) as $index => $size) {
                if (! is_string($size) || $size === '') {
                    continue;
                }
                $out[$size] = max(0, $base + ($index === $count - 1 ? $remainder : 0));
            }

            return $out;
        }

        $out = [];
        foreach ($raw as $size => $qty) {
            if (! is_string($size) && ! is_int($size)) {
                continue;
            }
            $key = (string) $size;
            if ($key === '') {
                continue;
            }
            $out[$key] = max(0, (int) $qty);
        }

        return $out;
    }

    public function sizeStock(string $size): int
    {
        return (int) ($this->normalizedSizeStocks()[$size] ?? 0);
    }

    public function totalStock(): int
    {
        return array_sum($this->normalizedSizeStocks());
    }

    /**
     * @return list<string>
     */
    public function availableSizeList(): array
    {
        return array_values(array_keys(array_filter(
            $this->normalizedSizeStocks(),
            fn (int $qty) => $qty > 0
        )));
    }

    /**
     * @return array<string, int>
     */
    public function onlineSizeStocks(): array
    {
        $onlineStoreIds = Store::query()->online()->pluck('id')->all();
        if ($onlineStoreIds === []) {
            return [];
        }

        $rows = $this->relationLoaded('storeStocks')
            ? $this->storeStocks
            : $this->storeStocks()->whereIn('store_id', $onlineStoreIds)->get();

        $out = [];
        foreach ($rows as $row) {
            if (! in_array($row->store_id, $onlineStoreIds, true)) {
                continue;
            }
            $out[$row->size] = ($out[$row->size] ?? 0) + (int) $row->quantity;
        }

        return $out;
    }

    public function onlineSizeStock(string $size): int
    {
        return (int) ($this->onlineSizeStocks()[$size] ?? 0);
    }

    /**
     * Rebuild product size_stocks/stock cache from product_store_stocks.
     */
    public function refreshAggregateFromStoreStocks(): void
    {
        $totals = $this->storeStocks()
            ->select('size', DB::raw('SUM(quantity) as total'))
            ->groupBy('size')
            ->pluck('total', 'size')
            ->map(fn ($qty) => (int) $qty)
            ->all();

        $this->forceFill([
            'size_stocks' => $totals,
            'sizes' => array_keys($totals),
            'stock' => array_sum($totals),
        ])->save();
    }

    /**
     * @param  array<int, array<string, int>>  $storeStocks  store_id => [size => qty]
     * @param  list<string>  $sizes
     */
    public function syncStoreStocks(array $storeStocks, array $sizes): void
    {
        $this->storeStocks()->delete();

        $rows = [];
        $now = now();
        foreach ($storeStocks as $storeId => $sizeMap) {
            $storeId = (int) $storeId;
            if ($storeId <= 0 || ! is_array($sizeMap)) {
                continue;
            }
            foreach ($sizes as $size) {
                $rows[] = [
                    'product_id' => $this->id,
                    'store_id' => $storeId,
                    'size' => $size,
                    'quantity' => max(0, (int) ($sizeMap[$size] ?? 0)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            ProductStoreStock::query()->insert($rows);
        }

        $this->refreshAggregateFromStoreStocks();
    }

    public function decrementOnlineSizeStock(string $size, int $quantity): void
    {
        $online = Store::query()->online()->lockForUpdate()->first();
        if (! $online) {
            abort(422, 'Online warehouse is not configured.');
        }

        $row = ProductStoreStock::query()
            ->where('product_id', $this->id)
            ->where('store_id', $online->id)
            ->where('size', $size)
            ->lockForUpdate()
            ->first();

        $current = (int) ($row?->quantity ?? 0);
        if ($quantity > $current) {
            abort(422, "Only {$current} left in size {$size} for {$this->name}");
        }

        if ($row) {
            $row->update(['quantity' => $current - $quantity]);
        }

        $this->refreshAggregateFromStoreStocks();
    }

    /** @deprecated Use decrementOnlineSizeStock for COD orders */
    public function decrementSizeStock(string $size, int $quantity): void
    {
        $this->decrementOnlineSizeStock($size, $quantity);
    }

    public function formattedPrice(): string
    {
        return 'Rs. '.number_format((float) $this->price, 2);
    }

    public function mainImageUrl(): string
    {
        $image = $this->relationLoaded('primaryImage')
            ? $this->primaryImage
            : $this->primaryImage()->first();

        if (! $image && $this->relationLoaded('images')) {
            $image = $this->images->first();
        }

        $image ??= $this->images()->orderBy('sort_order')->first();

        return $image?->url() ?? url(asset('images/placeholder-product.svg'));
    }
}
