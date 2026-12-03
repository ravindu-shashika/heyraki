@extends('layouts.storefront')

@section('title', 'Contact — Heyraki')

@section('content')
<main class="max-w-[720px] mx-auto px-4 sm:px-8 py-12">
    <h1 class="text-3xl font-extrabold tracking-tight mb-2">Contact</h1>
    <p class="text-sm text-zinc-600 mb-8">Order support, sizing, and custom teamwear enquiries.</p>

    <form method="POST" action="{{ route('contact.submit') }}" class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
        @csrf
        <div>
            <label class="text-xs font-bold">Name</label>
            <input name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Phone</label>
            <input name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="text-xs font-bold">Topic</label>
            <select name="topic" class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">
                <option>Order & Sizing Support</option>
                <option>Teamwear / Custom Pack</option>
                <option>Wholesale</option>
                <option>Other</option>
            </select>
        </div>
        <div>
            <label class="text-xs font-bold">Message</label>
            <textarea name="message" rows="5" required class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2.5 text-sm">{{ old('message') }}</textarea>
        </div>
        <button class="w-full py-3.5 rounded-xl bg-zinc-950 text-white font-bold text-sm">Send message</button>
    </form>
</main>
@endsection
