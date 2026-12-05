<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamwearPreorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamwearPreorderController extends Controller
{
    public function index(): View
    {
        $preorders = TeamwearPreorder::query()
            ->with(['item.school'])
            ->withCount('members')
            ->latest()
            ->paginate(20);

        return view('admin.preorders.index', compact('preorders'));
    }

    public function show(TeamwearPreorder $preorder): View
    {
        $preorder->load(['item.school', 'members' => fn ($q) => $q->latest()]);

        return view('admin.preorders.show', [
            'preorder' => $preorder,
            'catalog' => TeamwearPreorder::COLLECT_FIELD_CATALOG,
            'membersCount' => $preorder->members->count(),
        ]);
    }

    public function updateQuantity(Request $request, TeamwearPreorder $preorder): RedirectResponse
    {
        $filled = $preorder->members()->count();

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:'.$filled],
        ], [
            'quantity.min' => 'Quantity cannot be below the number of members already filled ('.$filled.').',
        ]);

        $preorder->update(['quantity' => (int) $data['quantity']]);

        return back()->with('success', 'Quantity updated.');
    }

    public function updateCollectFields(Request $request, TeamwearPreorder $preorder): RedirectResponse
    {
        $data = $request->validate([
            'collect_fields' => ['nullable', 'array'],
            'collect_fields.*' => ['string', Rule::in(TeamwearPreorder::allowedCollectFieldKeys())],
        ]);

        $preorder->update([
            'collect_fields' => TeamwearPreorder::sanitizeCollectFields($data['collect_fields'] ?? []),
        ]);

        return back()->with('success', 'Member fields updated.');
    }

    public function updateStatus(Request $request, TeamwearPreorder $preorder): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                TeamwearPreorder::STATUS_OPEN,
                TeamwearPreorder::STATUS_CLOSED,
                TeamwearPreorder::STATUS_FULFILLED,
            ])],
        ]);

        $preorder->update(['status' => $data['status']]);

        return back()->with('success', 'Status updated.');
    }
}
