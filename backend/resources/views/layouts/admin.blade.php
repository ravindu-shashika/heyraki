<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Heyraki Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @stack('head')
</head>
<body class="min-h-screen bg-[#F7F7F5] text-zinc-900 font-sans antialiased">
@php
    $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
    $navLink = function (bool $active) {
        return 'admin-nav-link'.($active ? ' is-active' : '');
    };
@endphp
    <div class="admin-shell">
        <div id="admin-sidebar-overlay" class="admin-overlay"></div>

        <aside id="admin-sidebar" class="admin-sidebar">
            <div class="admin-sidebar-brand">
                <a href="{{ route('admin.dashboard') }}">
                    <div class="admin-sidebar-brand-mark">HEYRAKI</div>
                    <div class="admin-sidebar-brand-sub">Admin</div>
                </a>
            </div>

            <nav class="admin-sidebar-nav">
                <p class="admin-nav-group">Overview</p>
                <a class="{{ $navLink(request()->routeIs('admin.dashboard')) }}" href="{{ route('admin.dashboard') }}">
                    @include('admin.partials.nav-icon', ['name' => 'dashboard'])
                    <span>Dashboard</span>
                </a>

                <p class="admin-nav-group">Catalog</p>
                <a class="{{ $navLink(request()->routeIs('admin.products.*')) }}" href="{{ route('admin.products.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'products'])
                    <span>Products</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.brands.*')) }}" href="{{ route('admin.brands.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'brands'])
                    <span>Brands</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.categories.*')) }}" href="{{ route('admin.categories.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'categories'])
                    <span>Categories</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.subcategories.*')) }}" href="{{ route('admin.subcategories.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'subcategories'])
                    <span>Subcategories</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.tags.*')) }}" href="{{ route('admin.tags.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'tags'])
                    <span>Tags</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.banners.*')) }}" href="{{ route('admin.banners.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'banners'])
                    <span>Banners</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.stores.*')) }}" href="{{ route('admin.stores.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'stores'])
                    <span>Stores</span>
                </a>

                <p class="admin-nav-group">Teamwear</p>
                <a class="{{ $navLink(request()->routeIs('admin.schools.*')) }}" href="{{ route('admin.schools.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'teams'])
                    <span>Teams</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.teamwear.*') && ! request()->routeIs('admin.teamwear-categories.*') && ! request()->routeIs('admin.teamwear-subcategories.*')) }}" href="{{ route('admin.teamwear.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'teamwear'])
                    <span>Items</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.teamwear-categories.*')) }}" href="{{ route('admin.teamwear-categories.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'grid'])
                    <span>Categories</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.teamwear-subcategories.*')) }}" href="{{ route('admin.teamwear-subcategories.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'subcategories'])
                    <span>Subcategories</span>
                </a>

                <p class="admin-nav-group">Content</p>
                <a class="{{ $navLink(request()->routeIs('admin.content-blocks.*')) }}" href="{{ route('admin.content-blocks.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'content'])
                    <span>Site content</span>
                </a>

                <p class="admin-nav-group">Sales</p>
                <a class="{{ $navLink(request()->routeIs('admin.orders.*')) }}" href="{{ route('admin.orders.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'orders'])
                    <span>Orders</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.members.*')) }}" href="{{ route('admin.members.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'members'])
                    <span>Members</span>
                </a>
                <a class="{{ $navLink(request()->routeIs('admin.preorders.*')) }}" href="{{ route('admin.preorders.index') }}">
                    @include('admin.partials.nav-icon', ['name' => 'preorders'])
                    <span>Preorders</span>
                </a>
            </nav>

            <div class="admin-sidebar-footer">
                <div class="admin-sidebar-user">
                    <p class="text-[10px] uppercase tracking-[0.12em] font-bold text-zinc-500">Signed in</p>
                    <p class="text-[13px] font-semibold truncate mt-0.5">{{ auth()->user()?->name ?? 'Admin' }}</p>
                    <p class="text-[11px] text-zinc-500 truncate">{{ auth()->user()?->email }}</p>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="admin-sidebar-logout">Log out</button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="sticky top-0 z-30 bg-[#F7F7F5]/95 backdrop-blur border-b border-zinc-200/80">
                <div class="px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button id="admin-menu-btn" type="button" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-zinc-200 bg-white text-zinc-800" aria-label="Open menu">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
                        </button>
                        <div class="min-w-0">
                            <p class="text-[11px] uppercase tracking-[0.16em] text-zinc-500 font-bold">Heyraki Admin</p>
                            <h1 class="text-base sm:text-lg font-extrabold leading-tight truncate">@yield('title', 'Dashboard')</h1>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        @if ($frontendUrl !== '')
                            <a href="{{ $frontendUrl }}" target="_blank" rel="noopener noreferrer" class="admin-btn hidden sm:inline-flex">
                                View storefront
                            </a>
                        @endif
                        @if (request()->routeIs('admin.products.*', 'admin.brands.*', 'admin.categories.*', 'admin.subcategories.*', 'admin.tags.*'))
                            <a href="{{ route('admin.products.create') }}" class="admin-btn-primary">+ Product</a>
                        @endif
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-8">
                @if (session('success'))
                    <div class="admin-flash admin-flash-success" data-admin-flash>
                        <span>{{ session('success') }}</span>
                        <button type="button" class="text-xs font-bold underline shrink-0" data-dismiss-flash>Dismiss</button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="admin-flash admin-flash-error" data-admin-flash>
                        <span>{{ session('error') }}</span>
                        <button type="button" class="text-xs font-bold underline shrink-0" data-dismiss-flash>Dismiss</button>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        (() => {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-sidebar-overlay');
            const btn = document.getElementById('admin-menu-btn');
            if (!sidebar || !overlay || !btn) return;

            const open = () => {
                sidebar.classList.add('is-open');
                overlay.classList.add('is-open');
            };
            const close = () => {
                sidebar.classList.remove('is-open');
                overlay.classList.remove('is-open');
            };

            btn.addEventListener('click', open);
            overlay.addEventListener('click', close);

            document.querySelectorAll('[data-dismiss-flash]').forEach((el) => {
                el.addEventListener('click', () => el.closest('[data-admin-flash]')?.remove());
            });
        })();

        window.heyrakiConfirm = async function (options = {}) {
            const result = await Swal.fire({
                title: options.title || 'Are you sure?',
                text: options.text || 'This action cannot be undone.',
                icon: options.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#27272a',
                confirmButtonText: options.confirmText || 'Yes, delete it',
                cancelButtonText: options.cancelText || 'Cancel',
                reverseButtons: true,
                focusCancel: true,
            });

            return result.isConfirmed;
        };

        document.addEventListener('click', async (event) => {
            const btn = event.target.closest('[data-swal-confirm]');
            if (!btn) return;

            event.preventDefault();

            const confirmed = await window.heyrakiConfirm({
                title: btn.dataset.swalTitle || 'Are you sure?',
                text: btn.dataset.swalText || 'This action cannot be undone.',
                confirmText: btn.dataset.swalConfirmText || 'Yes, delete it',
            });

            if (!confirmed) return;

            const formId = btn.getAttribute('form') || btn.dataset.swalForm;
            if (formId) {
                document.getElementById(formId)?.submit();
                return;
            }

            const form = btn.closest('form');
            if (form) form.submit();
        });
    </script>
    @stack('scripts')
</body>
</html>
