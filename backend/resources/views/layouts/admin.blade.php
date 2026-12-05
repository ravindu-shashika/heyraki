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
<body class="min-h-screen bg-[#F4F3F0] text-zinc-900 font-sans antialiased">
    <div class="admin-shell">
        <div id="admin-sidebar-overlay" class="admin-overlay"></div>

        <aside id="admin-sidebar" class="admin-sidebar">
            <div class="px-5 pt-6 pb-4 border-b border-white/10">
                <a href="{{ route('admin.dashboard') }}" class="block">
                    <span class="font-display italic text-3xl tracking-tight">HEYRAKI</span>
                    <span class="block text-[11px] uppercase tracking-[0.2em] text-zinc-400 mt-1">Admin Console</span>
                </a>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
                <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-zinc-500">Overview</p>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.dashboard') }}">
                    <span class="w-5 text-center opacity-70">◈</span> Dashboard
                </a>

                <p class="px-3 pt-5 pb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-zinc-500">Catalog</p>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.products.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.products.index') }}">
                    <span class="w-5 text-center opacity-70">▣</span> Products
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.brands.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.brands.index') }}">
                    <span class="w-5 text-center opacity-70">◎</span> Brands
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.categories.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.categories.index') }}">
                    <span class="w-5 text-center opacity-70">▤</span> Categories
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.subcategories.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.subcategories.index') }}">
                    <span class="w-5 text-center opacity-70">▥</span> Subcategories
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.banners.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.banners.index') }}">
                    <span class="w-5 text-center opacity-70">▦</span> Banners
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.stores.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.stores.index') }}">
                    <span class="w-5 text-center opacity-70">⌂</span> Stores
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.schools.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.schools.index') }}">
                    <span class="w-5 text-center opacity-70">✸</span> Schools
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.teamwear.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.teamwear.index') }}">
                    <span class="w-5 text-center opacity-70">▧</span> Teamwear
                </a>

                <p class="px-3 pt-5 pb-2 text-[10px] font-bold uppercase tracking-[0.18em] text-zinc-500">Sales</p>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.orders.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.orders.index') }}">
                    <span class="w-5 text-center opacity-70">⬡</span> Orders
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.members.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.members.index') }}">
                    <span class="w-5 text-center opacity-70">◉</span> Members
                </a>
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.preorders.*') ? 'bg-white text-zinc-950 font-semibold' : 'text-zinc-300 hover:bg-white/10 hover:text-white' }}" href="{{ route('admin.preorders.index') }}">
                    <span class="w-5 text-center opacity-70">▣</span> Preorders
                </a>
            </nav>

            <div class="p-4 border-t border-white/10">
                <div class="rounded-xl bg-white/5 px-3 py-3 mb-3">
                    <p class="text-xs text-zinc-400">Signed in as</p>
                    <p class="text-sm font-semibold truncate">{{ auth()->user()?->name ?? 'Admin' }}</p>
                    <p class="text-[11px] text-zinc-500 truncate">{{ auth()->user()?->email }}</p>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="w-full px-3 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold">Logout</button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="sticky top-0 z-30 bg-[#F4F3F0]/95 backdrop-blur border-b border-zinc-200/80">
                <div class="px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button id="admin-menu-btn" type="button" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-zinc-200 bg-white text-zinc-800" aria-label="Open menu">
                            ☰
                        </button>
                        <div class="min-w-0">
                            <p class="text-[11px] uppercase tracking-[0.16em] text-zinc-500 font-bold">Heyraki Admin</p>
                            <h1 class="text-base sm:text-lg font-extrabold leading-tight truncate">@yield('title', 'Dashboard')</h1>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <a href="{{ route('admin.products.create') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold hover:bg-zinc-800">+ Product</a>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-8">
                @if (session('success'))
                    <div class="mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm font-medium">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 text-sm font-medium">{{ session('error') }}</div>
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
