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
            'custom_labels' => ['nullable', 'array'],
            'custom_labels.*' => ['nullable', 'string', 'max:80'],
            'custom_keys' => ['nullable', 'array'],
            'custom_keys.*' => ['nullable', 'string', 'max:40'],
        ]);

        $customMap = [];
        $labels = array_values($data['custom_labels'] ?? []);
        $keys = array_values($data['custom_keys'] ?? []);

        foreach ($labels as $index => $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }

            $rawKey = trim((string) ($keys[$index] ?? ''));
            $key = TeamwearPreorder::normalizeCustomFieldKey(
                $rawKey !== '' ? $rawKey : $label
            );

            if ($key === '' || isset(TeamwearPreorder::COLLECT_FIELD_CATALOG[$key])) {
                continue;
            }

            // Keep first label if duplicate keys collide.
            if (! isset($customMap[$key])) {
                $customMap[$key] = $label;
            }
        }

        $catalogEnabled = collect($data['collect_fields'] ?? [])
            ->filter(fn ($key) => is_string($key) && isset(TeamwearPreorder::COLLECT_FIELD_CATALOG[$key]))
            ->unique()
            ->values()
            ->all();

        // Catalog order first (catalog constant order), then custom keys in form order.
        $orderedCatalog = [];
        foreach (TeamwearPreorder::COLLECT_FIELD_CATALOG as $key => $_label) {
            if (in_array($key, $catalogEnabled, true)) {
                $orderedCatalog[] = $key;
            }
        }

        $collectFields = TeamwearPreorder::sanitizeCollectFields(
            [...$orderedCatalog, ...array_keys($customMap)],
            $customMap
        );

        $preorder->update([
            'collect_fields' => $collectFields,
            'custom_collect_fields' => $customMap !== [] ? $customMap : null,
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
            'delivery_date' => ['nullable', 'date'],
        ]);

        $preorder->update([
            'status' => $data['status'],
            'delivery_date' => $data['delivery_date'] ?? null,
        ]);

        return back()->with('success', 'Preorder updated.');
    }
}
