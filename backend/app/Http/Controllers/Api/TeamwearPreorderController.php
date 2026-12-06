<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TeamwearItem;
use App\Models\TeamwearPreorder;
use App\Models\TeamwearPreorderMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamwearPreorderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'teamwear_item_id' => ['nullable', 'integer', 'exists:teamwear_items,id'],
            'slug' => ['nullable', 'string', 'max:200'],
            'organizer_name' => ['required', 'string', 'max:160'],
            'organizer_phone' => ['required', 'string', 'regex:/^\d{10}$/'],
            'quantity' => ['required', 'integer', 'min:1'],
            'color' => ['nullable', 'string', 'max:80'],
            'event_name' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (empty($data['teamwear_item_id']) && empty($data['slug'])) {
            throw ValidationException::withMessages([
                'slug' => 'Provide teamwear_item_id or slug.',
            ]);
        }

        $itemQuery = TeamwearItem::query()->active();
        if (! empty($data['teamwear_item_id'])) {
            $itemQuery->where('id', $data['teamwear_item_id']);
        } else {
            $itemQuery->where('slug', $data['slug']);
        }
        $item = $itemQuery->firstOrFail();

        if (! $item->show_preorder) {
            throw ValidationException::withMessages([
                'slug' => 'Preorder is not available for this pack.',
            ]);
        }

        if ((int) $data['quantity'] < (int) $item->min_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least '.$item->min_quantity.'.',
            ]);
        }

        $color = isset($data['color']) ? trim((string) $data['color']) : null;
        if ($color !== null && $color !== '') {
            $options = $item->color_options ?? [];
            if ($options !== [] && ! in_array($color, $options, true)) {
                throw ValidationException::withMessages([
                    'color' => 'Selected color is not available for this pack.',
                ]);
            }
        } else {
            $color = null;
        }

        $preorder = TeamwearPreorder::query()->create([
            'teamwear_item_id' => $item->id,
            'organizer_name' => $data['organizer_name'],
            'organizer_phone' => $data['organizer_phone'],
            'event_name' => $data['event_name'] ?? null,
            'notes' => $data['notes'] ?? null,
            'color' => $color,
            'quantity' => (int) $data['quantity'],
            'collect_fields' => ['size'],
            'status' => TeamwearPreorder::STATUS_OPEN,
        ]);

        return response()->json([
            'data' => $this->preorderPayload($preorder->fresh(['item.school', 'item.images', 'members'])),
        ], 201);
    }

    public function show(string $token): JsonResponse
    {
        $preorder = TeamwearPreorder::query()
            ->with(['item.school', 'item.images', 'members'])
            ->where('share_token', $token)
            ->firstOrFail();

        return response()->json([
            'data' => $this->preorderPayload($preorder),
        ]);
    }

    public function storeMember(Request $request, string $token): JsonResponse
    {
        $preorder = TeamwearPreorder::query()
            ->with('item')
            ->where('share_token', $token)
            ->firstOrFail();

        $collectKeys = $preorder->sanitizedCollectFieldKeys();
        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^\d{10}$/'],
        ];

        foreach ($collectKeys as $key) {
            $rules[$key] = ['required', 'string', 'max:200'];
        }

        $data = $request->validate($rules);
        $item = $preorder->item;
        if (! $item) {
            abort(404);
        }

        if (in_array('size', $collectKeys, true)) {
            $sizes = $item->available_sizes ?? [];
            if ($sizes !== [] && ! in_array($data['size'], $sizes, true)) {
                throw ValidationException::withMessages([
                    'size' => 'Selected size is not available for this pack.',
                ]);
            }
        }

        if (in_array('color', $collectKeys, true)) {
            $colors = $item->color_options ?? [];
            if ($colors !== [] && ! in_array($data['color'], $colors, true)) {
                throw ValidationException::withMessages([
                    'color' => 'Selected color is not available for this pack.',
                ]);
            }
        }

        $member = DB::transaction(function () use ($preorder, $data, $collectKeys) {
            /** @var TeamwearPreorder $locked */
            $locked = TeamwearPreorder::query()
                ->whereKey($preorder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TeamwearPreorder::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'preorder' => 'This preorder is closed.',
                ]);
            }

            $filled = $locked->members()->count();
            if ($filled >= (int) $locked->quantity) {
                throw ValidationException::withMessages([
                    'preorder' => 'All member slots are filled.',
                ]);
            }

            $answers = [];
            foreach ($collectKeys as $key) {
                $answers[$key] = trim((string) $data[$key]);
            }

            return TeamwearPreorderMember::query()->create([
                'teamwear_preorder_id' => $locked->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'answers' => $answers,
            ]);
        });

        $preorder->refresh()->load(['item.school', 'item.images', 'members']);

        return response()->json([
            'data' => [
                'member' => [
                    'id' => $member->id,
                    'name' => $member->name,
                ],
                'preorder' => $this->preorderPayload($preorder),
            ],
        ], 201);
    }

    private function preorderPayload(TeamwearPreorder $preorder): array
    {
        $item = $preorder->item;
        $filled = $preorder->membersCount();
        $remaining = max(0, (int) $preorder->quantity - $filled);
        $accepting = $preorder->status === TeamwearPreorder::STATUS_OPEN && $remaining > 0;

        $closedReason = null;
        if ($preorder->status !== TeamwearPreorder::STATUS_OPEN) {
            $closedReason = 'This preorder is '.$preorder->status.'.';
        } elseif ($remaining === 0) {
            $closedReason = 'All member slots are filled.';
        }

        return [
            'id' => $preorder->id,
            'status' => $preorder->status,
            'quantity' => (int) $preorder->quantity,
            'members_count' => $filled,
            'slots_remaining' => $accepting ? $remaining : 0,
            'accepting_members' => $accepting,
            'closed_reason' => $closedReason,
            'share_token' => $preorder->share_token,
            'share_path' => $preorder->sharePath(),
            'share_url' => $preorder->shareUrl(),
            'event_name' => $preorder->event_name,
            'color' => $preorder->color,
            'collect_fields' => $preorder->collectFieldsWithLabels(),
            'available_sizes' => $item?->available_sizes ?? [],
            'color_options' => $item?->color_options ?? [],
            'item' => $item ? [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
                'summary' => $item->summary,
                'description' => $item->description,
                'image_url' => $item->imageUrl(),
                'images' => $item->imagesPayload(),
                'fabric_details' => $item->fabric_details,
                'gsm' => $item->gsm,
                'fit' => $item->fit,
                'size_chart' => $item->size_chart,
                'school' => $item->school ? [
                    'id' => $item->school->id,
                    'name' => $item->school->name,
                    'slug' => $item->school->slug,
                    'logo_url' => $item->school->logoUrl(),
                ] : null,
            ] : null,
        ];
    }
}
