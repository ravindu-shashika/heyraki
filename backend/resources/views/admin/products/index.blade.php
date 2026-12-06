@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <p class="text-sm text-zinc-500">{{ $products->total() }} products in catalog</p>
    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex items-center gap-2">
            <label class="text-xs font-bold text-zinc-600" for="per_page">Per page</label>
            <select
                id="per_page"
                name="per_page"
                onchange="this.form.submit()"
                class="rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm"
            >
                @foreach ([10, 20, 50] as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('admin.products.create') }}" class="admin-btn-primary">Add product</a>
    </div>
</div>

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Brand</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php $sizeStocks = $product->normalizedSizeStocks(); @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $product->mainImageUrl() }}" alt="" class="w-12 h-14 object-cover rounded-lg bg-zinc-100">
                                <div>
                                    <p class="font-semibold">{{ $product->name }}</p>
                                    <p class="text-xs text-zinc-500">{{ $product->category?->name }} · {{ $product->tag?->name ?? '—' }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $product->brand?->name }}</td>
                        <td class="font-mono">{{ $product->formattedPrice() }}</td>
                        <td>
                            <p class="font-semibold tabular-nums {{ $product->totalStock() === 0 ? 'text-rose-600' : 'text-zinc-950' }}">
                                {{ $product->totalStock() }}
                            </p>
                            @if ($sizeStocks !== [])
                                <p class="mt-0.5 text-[11px] text-zinc-500 leading-snug">
                                    @foreach ($sizeStocks as $size => $qty)
                                        <span class="inline-block mr-1.5">{{ $size }}:{{ $qty }}</span>
                                    @endforeach
                                </p>
                            @endif
                        </td>
                        <td>
                            @if ($product->is_active)
                                <span class="admin-status-pill bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="admin-status-pill bg-zinc-100 text-zinc-600">Hidden</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.products.edit', $product),
                                'deleteUrl' => route('admin.products.destroy', $product),
                                'deleteConfirm' => 'Delete this product?',
                            ])
                        </td>
                    </tr>
                @empty
                    @include('admin.partials.empty-state', [
                        'colspan' => 6,
                        'title' => 'No products yet',
                        'description' => 'Add your first product to start the catalog.',
                        'actionUrl' => route('admin.products.create'),
                        'actionLabel' => 'Add product',
                    ])
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('admin.partials.pagination', ['paginator' => $products])
@endsection
