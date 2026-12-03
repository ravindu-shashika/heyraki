<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Heyraki — Streetwear, Activewear & College Apparel')</title>
    <meta name="description" content="@yield('meta_description', 'Sri Lankan streetwear, activewear, and collegiate teamwear. Cash on delivery islandwide.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-zinc-950 antialiased font-sans">
    @include('storefront.partials.header')

    @if (session('success'))
        <div class="max-w-[1380px] mx-auto px-4 sm:px-8 pt-4">
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm">{{ session('success') }}</div>
        </div>
    @endif
    @if (session('error'))
        <div class="max-w-[1380px] mx-auto px-4 sm:px-8 pt-4">
            <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 text-sm">{{ session('error') }}</div>
        </div>
    @endif

    @yield('content')

    @include('storefront.partials.footer')
</body>
</html>
