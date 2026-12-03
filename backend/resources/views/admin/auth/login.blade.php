<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — Heyraki</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B0B0D] text-white font-sans antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <div class="relative hidden lg:flex flex-col justify-between p-12 overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,rgba(225,29,72,0.25),transparent_45%),radial-gradient(circle_at_80%_70%,rgba(255,255,255,0.08),transparent_40%)]"></div>
            <div class="relative">
                <p class="font-display italic text-5xl tracking-tight">HEYRAKI</p>
                <p class="mt-3 text-zinc-400 text-sm max-w-sm">Streetwear operations console — catalog, banners, and COD order pipeline.</p>
            </div>
            <div class="relative space-y-3 text-sm text-zinc-400">
                <p>Products · Brands · Categories</p>
                <p>Homepage banners · Order status</p>
                <p>Dashboard analytics</p>
            </div>
        </div>

        <div class="flex items-center justify-center p-6 sm:p-10 bg-[#F4F3F0] text-zinc-950">
            <form method="POST" action="{{ route('admin.login.submit') }}" class="w-full max-w-md bg-white rounded-3xl border border-zinc-200 p-8 shadow-[0_24px_60px_rgba(15,15,20,0.08)] space-y-5">
                @csrf
                <div>
                    <p class="font-display italic text-4xl lg:hidden mb-2">HEYRAKI</p>
                    <h1 class="text-2xl font-extrabold tracking-tight">Admin login</h1>
                    <p class="text-sm text-zinc-500 mt-1">Sign in to manage the store.</p>
                </div>
                <div>
                    <label class="text-xs font-bold uppercase tracking-wider text-zinc-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@heyraki.com') }}" required class="mt-1.5 w-full rounded-xl border border-zinc-200 px-3.5 py-3 text-sm focus:outline-none focus:border-zinc-900">
                    @error('email')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-xs font-bold uppercase tracking-wider text-zinc-600">Password</label>
                    <input type="password" name="password" required class="mt-1.5 w-full rounded-xl border border-zinc-200 px-3.5 py-3 text-sm focus:outline-none focus:border-zinc-900">
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-600"><input type="checkbox" name="remember" class="rounded border-zinc-300"> Remember me</label>
                <button class="w-full py-3.5 rounded-xl bg-zinc-950 text-white font-bold text-sm hover:bg-zinc-800">Sign in</button>
            </form>
        </div>
    </div>
</body>
</html>
