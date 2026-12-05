<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamwearItemResource;
use App\Models\TeamwearItem;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamwearController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $items = TeamwearItem::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return TeamwearItemResource::collection($items);
    }

    public function show(string $slug): TeamwearItemResource
    {
        $item = TeamwearItem::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return new TeamwearItemResource($item);
    }
}
