<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(): View
    {
        $members = Member::query()
            ->withCount('orders')
            ->latest()
            ->paginate(20);

        return view('admin.members.index', compact('members'));
    }

    public function show(Member $member): View
    {
        $member->load(['orders' => fn ($q) => $q->with('items')->latest()]);

        return view('admin.members.show', compact('member'));
    }
}
