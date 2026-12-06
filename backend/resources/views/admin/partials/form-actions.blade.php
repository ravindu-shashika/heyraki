@php
    $saveLabel = $saveLabel ?? 'Save';
    $cancelUrl = $cancelUrl ?? null;
@endphp
<div class="flex flex-wrap gap-3 pt-2">
    <button type="submit" class="admin-btn-primary">{{ $saveLabel }}</button>
    @if ($cancelUrl)
        <a href="{{ $cancelUrl }}" class="admin-btn">Cancel</a>
    @endif
</div>
