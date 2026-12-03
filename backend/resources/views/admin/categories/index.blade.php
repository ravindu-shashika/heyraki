@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-zinc-500">Gender → division → subcategory tree</p>
    <a href="{{ route('admin.categories.create') }}" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-sm font-bold">Add category</a>
</div>
<div class="space-y-4">
    @forelse ($genders as $gender)
        <div class="bg-white rounded-2xl border border-zinc-200 p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-zinc-500">Gender</p>
                    <h2 class="font-extrabold text-lg">{{ $gender->name }}</h2>
                </div>
                @include('admin.partials.action-buttons', [
                    'editUrl' => route('admin.categories.edit', $gender),
                    'deleteUrl' => route('admin.categories.destroy', $gender),
                    'deleteConfirm' => 'Delete this gender category?',
                ])
            </div>
            <div class="mt-4 space-y-4">
                @foreach ($gender->children as $division)
                    <div class="pl-4 border-l border-zinc-200">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-bold">{{ $division->name }} <span class="text-xs font-normal text-zinc-500">division</span></p>
                            @include('admin.partials.action-buttons', [
                                'editUrl' => route('admin.categories.edit', $division),
                                'deleteUrl' => route('admin.categories.destroy', $division),
                                'deleteConfirm' => 'Delete this division?',
                            ])
                        </div>
                        <ul class="mt-2 space-y-2">
                            @foreach ($division->children as $sub)
                                <li class="flex items-center justify-between gap-3 text-sm text-zinc-700">
                                    <span>{{ $sub->name }}</span>
                                    @include('admin.partials.action-buttons', [
                                        'editUrl' => route('admin.categories.edit', $sub),
                                        'deleteUrl' => route('admin.categories.destroy', $sub),
                                        'deleteConfirm' => 'Delete this subcategory?',
                                    ])
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-zinc-200 p-10 text-center text-zinc-500">No categories yet.</div>
    @endforelse
</div>
@endsection
