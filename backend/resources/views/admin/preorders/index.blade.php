@extends('layouts.admin')

@section('title', 'Teamwear Preorders')

@section('content')
<div class="flex items-center justify-between mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-extrabold">Teamwear Preorders</h1>
        <p class="text-sm text-zinc-500">Organizer requests and member fill links</p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wider text-zinc-500">
                <tr>
                    <th class="px-5 py-3 font-bold">Item</th>
                    <th class="px-5 py-3 font-bold">Organizer</th>
                    <th class="px-5 py-3 font-bold">Filled</th>
                    <th class="px-5 py-3 font-bold">Status</th>
                    <th class="px-5 py-3 font-bold">Created</th>
                    <th class="px-5 py-3 font-bold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($preorders as $preorder)
                    @php
                        $filled = (int) ($preorder->members_count ?? 0);
                        $remaining = max(0, (int) $preorder->quantity - $filled);
                    @endphp
                    <tr>
                        <td class="px-5 py-3">
                            <p class="font-semibold text-zinc-950">{{ $preorder->item?->name ?? '—' }}</p>
                            <p class="text-xs text-zinc-500">{{ $preorder->item?->school?->name }}</p>
                        </td>
                        <td class="px-5 py-3">
                            <p class="font-semibold">{{ $preorder->organizer_name }}</p>
                            <p class="text-xs text-zinc-500 font-mono">{{ $preorder->organizer_phone }}</p>
                        </td>
                        <td class="px-5 py-3 font-mono tabular-nums">
                            {{ $filled }} / {{ $preorder->quantity }}
                            <span class="text-xs text-zinc-500">({{ $remaining }} left)</span>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide
                                {{ $preorder->status === 'open' ? 'bg-emerald-50 text-emerald-700' : ($preorder->status === 'fulfilled' ? 'bg-sky-50 text-sky-700' : 'bg-zinc-100 text-zinc-600') }}">
                                {{ $preorder->status }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-zinc-600">{{ $preorder->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('admin.preorders.show', $preorder) }}" class="text-xs font-bold underline hover:text-[#E11D48]">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-zinc-500">No preorders yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $preorders->links() }}</div>
@endsection
