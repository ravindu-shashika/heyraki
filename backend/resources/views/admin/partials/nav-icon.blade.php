@php
    $name = $name ?? 'dot';
@endphp
<svg class="admin-nav-icon" width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('dashboard')
        <rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>
        @break
    @case('products')
        <path d="m7.5 4.3 9 5.2"/><path d="M2.7 9.4 12 14.8l9.3-5.4"/><path d="M12 22V14.8"/><path d="m20.7 9.4-8.4-4.9a2 2 0 0 0-2 0L2 9.4"/><path d="M20.7 14.6v-5.2"/><path d="M3.3 14.6v-5.2"/>
        @break
    @case('brands')
        <circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/>
        @break
    @case('categories')
    @case('grid')
        <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
        @break
    @case('subcategories')
        <path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>
        @break
    @case('tags')
        <path d="M12.6 2.3a1 1 0 0 0-.9-.3L3.7 3.5a1 1 0 0 0-.8.8L1.6 12a1 1 0 0 0 .3.9l9.6 9.6a1 1 0 0 0 1.4 0l7.7-7.7a1 1 0 0 0 0-1.4Z"/><circle cx="7.5" cy="7.5" r="1.5" fill="currentColor" stroke="none"/>
        @break
    @case('banners')
        <rect width="18" height="14" x="3" y="5" rx="2"/><circle cx="8.5" cy="10.5" r="1.5"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>
        @break
    @case('stores')
        <path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/><path d="M3 10.6 12 3l9 7.6"/><path d="M5 9.8V21h14V9.8"/>
        @break
    @case('teams')
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        @break
    @case('teamwear')
        <path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>
        @break
    @case('content')
        <path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/>
        @break
    @case('orders')
        <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
        @break
    @case('members')
        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
        @break
    @case('preorders')
        <path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M10 14h4"/><path d="M12 14v4"/>
        @break
    @default
        <circle cx="12" cy="12" r="2.5"/>
@endswitch
</svg>
