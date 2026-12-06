<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamwearCategoryResource;
use App\Models\TeamwearCategory;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamwearCategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = TeamwearCategory::query()
            ->with([
                'children' => fn ($q) => $q->where('type', 'subcategory')
                    ->where('is_active', true)
                    ->orderBy('sort_order'),
            ])
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return TeamwearCategoryResource::collection($categories);
    }
}
