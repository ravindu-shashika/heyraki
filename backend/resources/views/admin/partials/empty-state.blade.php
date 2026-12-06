@php
    $title = $title ?? 'Nothing here yet';
    $description = $description ?? 'Create your first item to get started.';
    $actionUrl = $actionUrl ?? null;
    $actionLabel = $actionLabel ?? null;
    $colspan = $colspan ?? 4;
@endphp
<tr>
    <td colspan="{{ $colspan }}" class="px-5 py-14 text-center">
        <p class="text-sm font-bold text-zinc-900">{{ $title }}</p>
        <p class="mt-1 text-sm text-zinc-500">{{ $description }}</p>
        @if ($actionUrl && $actionLabel)
            <a href="{{ $actionUrl }}" class="admin-btn-primary mt-4 inline-flex">{{ $actionLabel }}</a>
        @endif
    </td>
</tr>
