<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamwearItemResource;
use App\Models\TeamwearItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamwearController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = TeamwearItem::query()
            ->with(['school', 'images'])
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($school = $request->string('school')->toString()) {
            $query->whereHas('school', function ($q) use ($school) {
                if (ctype_digit($school)) {
                    $q->where('id', (int) $school);
                } else {
                    $q->where('slug', $school);
                }
            });
        }

        return TeamwearItemResource::collection($query->get());
    }

    public function show(string $slug): TeamwearItemResource
    {
        $item = TeamwearItem::query()
            ->with(['school', 'images'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return new TeamwearItemResource($item);
    }
}
