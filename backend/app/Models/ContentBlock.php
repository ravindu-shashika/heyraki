<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentBlock extends Model
{
    protected $fillable = [
        'key',
        'label',
        'group',
        'body',
        'url',
        'styles',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'styles' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return array{fontSize?: string, color?: string, backgroundColor?: string, fontWeight?: string, letterSpacing?: string}
     */
    public function normalizedStyles(): array
    {
        $styles = is_array($this->styles) ? $this->styles : [];

        return array_filter([
            'fontSize' => isset($styles['fontSize']) ? (string) $styles['fontSize'] : null,
            'color' => isset($styles['color']) ? (string) $styles['color'] : null,
            'backgroundColor' => isset($styles['backgroundColor']) ? (string) $styles['backgroundColor'] : null,
            'fontWeight' => isset($styles['fontWeight']) ? (string) $styles['fontWeight'] : null,
            'letterSpacing' => isset($styles['letterSpacing']) ? (string) $styles['letterSpacing'] : null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
