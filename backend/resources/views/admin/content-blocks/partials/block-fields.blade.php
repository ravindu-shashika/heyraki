@php
    /** @var \App\Models\ContentBlock $block */
    $styles = $block->normalizedStyles();
    $fontSize = old('blocks.'.$block->id.'.font_size', $styles['fontSize'] ?? '');
    $fontWeight = old('blocks.'.$block->id.'.font_weight', $styles['fontWeight'] ?? '');
    $color = old('blocks.'.$block->id.'.color', $styles['color'] ?? '');
    $bg = old('blocks.'.$block->id.'.background_color', $styles['backgroundColor'] ?? '');
    $letter = old('blocks.'.$block->id.'.letter_spacing', $styles['letterSpacing'] ?? '');
    $body = old('blocks.'.$block->id.'.body', $block->body);
    $url = old('blocks.'.$block->id.'.url', $block->url);
@endphp
{{-- Hidden fields synced from contenteditable + floating toolbar --}}
<input type="hidden" name="blocks[{{ $block->id }}][body]" value="{{ $body }}" data-field="body" data-block-key="{{ $block->key }}" data-block-id="{{ $block->id }}">
<input type="hidden" name="blocks[{{ $block->id }}][url]" value="{{ $url }}" data-field="url" data-block-key="{{ $block->key }}">
<input type="hidden" name="blocks[{{ $block->id }}][font_size]" value="{{ $fontSize }}" data-field="fontSize" data-block-key="{{ $block->key }}">
<input type="hidden" name="blocks[{{ $block->id }}][font_weight]" value="{{ $fontWeight }}" data-field="fontWeight" data-block-key="{{ $block->key }}">
<input type="hidden" name="blocks[{{ $block->id }}][color]" value="{{ $color }}" data-field="color" data-block-key="{{ $block->key }}">
<input type="hidden" name="blocks[{{ $block->id }}][background_color]" value="{{ $bg }}" data-field="backgroundColor" data-block-key="{{ $block->key }}">
<input type="hidden" name="blocks[{{ $block->id }}][letter_spacing]" value="{{ $letter }}" data-field="letterSpacing" data-block-key="{{ $block->key }}">
<input type="hidden" name="blocks[{{ $block->id }}][sort_order]" value="{{ old('blocks.'.$block->id.'.sort_order', $block->sort_order) }}">
