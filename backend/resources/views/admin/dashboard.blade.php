@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
@php
    $fmt = fn ($n) => 'Rs. '.number_format((float) $n, 2);
@endphp

<div class="mb-8">
    <p class="text-sm text-zinc-600">Store performance overview — COD orders, catalog health, and conversion signals.</p>
</div>

{{-- KPI cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="rounded-2xl bg-zinc-950 text-white p-5 shadow-[0_16px_40px_rgba(9,9,11,0.18)]">
        <p class="text-[11px] uppercase tracking-[0.16em] text-zinc-400 font-bold">Revenue today</p>
        <p class="text-2xl font-extrabold mt-3 font-mono">{{ $fmt($revenueToday) }}</p>
        <p class="text-xs text-zinc-400 mt-2">Month to date: {{ $fmt($revenueMonth) }}</p>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="rounded-2xl bg-white border border-zinc-200 p-5 hover:border-zinc-900 transition shadow-sm">
        <p class="text-[11px] uppercase tracking-[0.16em] text-zinc-500 font-bold">Orders</p>
        <p class="text-3xl font-extrabold mt-3">{{ $orderCount }}</p>
        <p class="text-xs text-amber-700 mt-2 font-semibold">{{ $pendingOrders }} pending COD</p>
    </a>
    <a href="{{ route('admin.products.index') }}" class="rounded-2xl bg-white border border-zinc-200 p-5 hover:border-zinc-900 transition shadow-sm">
        <p class="text-[11px] uppercase tracking-[0.16em] text-zinc-500 font-bold">Products</p>
        <p class="text-3xl font-extrabold mt-3">{{ $productCount }}</p>
        <p class="text-xs text-zinc-500 mt-2">{{ $activeProductCount }} active in catalog</p>
    </a>
    <div class="rounded-2xl bg-white border border-zinc-200 p-5 shadow-sm">
        <p class="text-[11px] uppercase tracking-[0.16em] text-zinc-500 font-bold">Catalog</p>
        <p class="text-3xl font-extrabold mt-3">{{ $brandCount + $bannerCount }}</p>
        <p class="text-xs text-zinc-500 mt-2">{{ $brandCount }} brands · {{ $categoryCount }} categories · {{ $bannerCount }} banners</p>
    </div>
</div>

{{-- Charts --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">
    <div class="xl:col-span-2 rounded-2xl bg-white border border-zinc-200 p-5 shadow-sm">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="font-extrabold text-lg">Orders & revenue</h2>
                <p class="text-xs text-zinc-500 mt-1">Last 14 days</p>
            </div>
            <span class="text-[11px] font-mono px-2.5 py-1 rounded-lg bg-zinc-100 text-zinc-600">COD only</span>
        </div>
        <div class="h-72">
            <canvas id="ordersRevenueChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl bg-white border border-zinc-200 p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="font-extrabold text-lg">Order status</h2>
            <p class="text-xs text-zinc-500 mt-1">Pipeline distribution</p>
        </div>
        <div class="h-72 flex items-center justify-center">
            <canvas id="orderStatusChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    {{-- Recent orders --}}
    <div class="xl:col-span-2 rounded-2xl bg-white border border-zinc-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between">
            <h2 class="font-extrabold">Recent orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold underline">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 text-left text-[11px] uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-5 py-3">Order</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Total</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr class="border-t border-zinc-100 hover:bg-zinc-50/80">
                            <td class="px-5 py-3">
                                <a class="font-semibold hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                <p class="text-[11px] text-zinc-500">{{ $order->created_at?->diffForHumans() }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <p>{{ $order->customerFullName() }}</p>
                                <p class="text-[11px] text-zinc-500">{{ $order->customer_city }}</p>
                            </td>
                            <td class="px-5 py-3 font-mono font-semibold">{{ $order->formattedTotal() }}</td>
                            <td class="px-5 py-3">
                                @php
                                    $badge = match ($order->status) {
                                        'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'confirmed' => 'bg-sky-50 text-sky-800 border-sky-200',
                                        'shipped' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                        'delivered' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'cancelled' => 'bg-rose-50 text-rose-800 border-rose-200',
                                        default => 'bg-zinc-50 text-zinc-700 border-zinc-200',
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-1 rounded-lg border text-[11px] font-bold capitalize {{ $badge }}">{{ $order->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-zinc-500">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-4">
        {{-- Top products --}}
        <div class="rounded-2xl bg-white border border-zinc-200 p-5 shadow-sm">
            <h2 class="font-extrabold mb-4">Top sellers</h2>
            <ul class="space-y-3">
                @forelse ($topProducts as $item)
                    <li class="flex items-start justify-between gap-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold truncate">{{ $item->product_name }}</p>
                            <p class="text-[11px] text-zinc-500">{{ $item->qty }} sold</p>
                        </div>
                        <p class="font-mono text-xs font-bold whitespace-nowrap">{{ $fmt($item->revenue) }}</p>
                    </li>
                @empty
                    <li class="text-sm text-zinc-500">No sales data yet.</li>
                @endforelse
            </ul>
        </div>

        {{-- Low stock --}}
        <div class="rounded-2xl bg-white border border-zinc-200 p-5 shadow-sm">
            <h2 class="font-extrabold mb-4">Low stock</h2>
            <ul class="space-y-3">
                @forelse ($lowStock as $product)
                    <li class="flex items-center gap-3">
                        <img src="{{ $product->mainImageUrl() }}" alt="" class="w-10 h-12 rounded-lg object-cover bg-zinc-100">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-semibold truncate block hover:underline">{{ $product->name }}</a>
                            <p class="text-[11px] text-zinc-500">{{ $product->brand?->name }}</p>
                        </div>
                        <span class="text-xs font-bold {{ $product->stock <= 5 ? 'text-rose-600' : 'text-amber-700' }}">{{ $product->stock }}</span>
                    </li>
                @empty
                    <li class="text-sm text-zinc-500">Stock levels look healthy.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script>
(() => {
    const labels = @json($chart['labels']);
    const orders = @json($chart['orders']);
    const revenue = @json($chart['revenue']);
    const statusLabels = @json($chart['statusLabels']);
    const statusSeries = @json($chart['statusSeries']);

    const ink = '#09090b';
    const muted = '#a1a1aa';

    const ordersCtx = document.getElementById('ordersRevenueChart');
    if (ordersCtx) {
        new Chart(ordersCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Orders',
                        data: orders,
                        backgroundColor: 'rgba(9,9,11,0.85)',
                        borderRadius: 8,
                        yAxisID: 'y',
                        order: 2,
                    },
                    {
                        type: 'line',
                        label: 'Revenue (LKR)',
                        data: revenue,
                        borderColor: '#e11d48',
                        backgroundColor: 'rgba(225,29,72,0.12)',
                        tension: 0.35,
                        fill: true,
                        pointRadius: 3,
                        pointBackgroundColor: '#e11d48',
                        yAxisID: 'y1',
                        order: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        labels: { boxWidth: 12, usePointStyle: true, color: ink },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: muted, maxRotation: 0 },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: muted, precision: 0 },
                        grid: { color: 'rgba(24,24,27,0.06)' },
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: muted,
                            callback: (v) => 'Rs. ' + Number(v).toLocaleString(),
                        },
                    },
                },
            },
        });
    }

    const statusCtx = document.getElementById('orderStatusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusSeries,
                    backgroundColor: ['#f59e0b', '#0ea5e9', '#6366f1', '#10b981', '#e11d48'],
                    borderWidth: 0,
                    hoverOffset: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, usePointStyle: true, color: ink, padding: 14 },
                    },
                },
            },
        });
    }
})();
</script>
@endpush
