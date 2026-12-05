<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SchoolResource;
use App\Models\School;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SchoolController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $schools = School::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return SchoolResource::collection($schools);
    }
}
