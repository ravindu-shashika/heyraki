@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <p class="text-sm text-zinc-500">{{ $products->total() }} products in catalog</p>
    </div>
    <div class="flex items-center gap-3">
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
        <a href="{{ route('admin.products.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add product</a>
    </div>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase text-zinc-500">
            <tr>
                <th class="px-5 py-3">Product</th>
                <th class="px-5 py-3">Brand</th>
                <th class="px-5 py-3">Price</th>
                <th class="px-5 py-3">Stock</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                @php $sizeStocks = $product->normalizedSizeStocks(); @endphp
                <tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $product->mainImageUrl() }}" alt="" class="w-12 h-14 object-cover rounded-lg bg-zinc-100">
                            <div>
                                <p class="font-semibold">{{ $product->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $product->category?->name }} · {{ $product->tag }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3">{{ $product->brand?->name }}</td>
                    <td class="px-5 py-3 font-mono">{{ $product->formattedPrice() }}</td>
                    <td class="px-5 py-3">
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
                    <td class="px-5 py-3">{{ $product->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="px-5 py-3 text-right">
                        @include('admin.partials.action-buttons', [
                            'editUrl' => route('admin.products.edit', $product),
                            'deleteUrl' => route('admin.products.destroy', $product),
                            'deleteConfirm' => 'Delete this product?',
                        ])
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-zinc-500">No products yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('admin.partials.pagination', ['paginator' => $products])
@endsection
