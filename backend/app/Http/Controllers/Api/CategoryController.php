<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $genders = Category::query()
            ->with([
                'children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->with([
                    'children' => fn ($c) => $c->where('is_active', true)->orderBy('sort_order'),
                ]),
            ])
            ->where('type', 'gender')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return CategoryResource::collection($genders);
    }
}
