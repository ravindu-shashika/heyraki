<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContentBlockResource;
use App\Models\ContentBlock;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContentBlockController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $blocks = ContentBlock::query()
            ->orderBy('group')
            ->orderBy('sort_order')
            ->get();

        return ContentBlockResource::collection($blocks);
    }
}
