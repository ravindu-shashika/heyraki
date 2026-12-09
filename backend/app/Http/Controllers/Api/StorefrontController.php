<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BannerResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ContentBlockResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SchoolResource;
use App\Http\Resources\TagResource;
use App\Http\Resources\TeamwearCategoryResource;
use App\Http\Resources\TeamwearItemResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Product;
use App\Models\School;
use App\Models\Tag;
use App\Models\TeamwearCategory;
use App\Models\TeamwearItem;
use Illuminate\Http\JsonResponse;

class StorefrontController extends Controller
{
    /**
     * Single bootstrap payload for the storefront homepage.
     * One HTTP request / one DB connection instead of eight parallel GETs.
     */
    public function __invoke(): JsonResponse
    {
        $products = Product::query()
            ->with(['brand', 'tag', 'primaryImage', 'images', 'category.parent', 'storeStocks.store'])
            ->active()
            ->orderByDesc('is_featured')
            ->latest()
            ->get();

        $categories = Category::query()
            ->with([
                'children' => fn ($q) => $q->where('type', 'subcategory')
                    ->where('is_active', true)
                    ->orderBy('sort_order'),
            ])
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $banners = Banner::query()
            ->active()
            ->orderBy('sort_order')
            ->get();

        $teamwear = TeamwearItem::query()
            ->with(['school', 'images', 'teamwearCategory.parent'])
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $teamwearCategories = TeamwearCategory::query()
            ->with([
                'children' => fn ($q) => $q->where('type', 'subcategory')
                    ->where('is_active', true)
                    ->orderBy('sort_order'),
            ])
            ->where('type', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $schools = School::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $contentBlocks = ContentBlock::query()
            ->orderBy('group')
            ->orderBy('sort_order')
            ->get();

        $tags = Tag::query()
            ->active()
            ->ordered()
            ->get();

        return response()->json([
            'products' => ProductResource::collection($products)->resolve(),
            'categories' => CategoryResource::collection($categories)->resolve(),
            'banners' => BannerResource::collection($banners)->resolve(),
            'teamwear' => TeamwearItemResource::collection($teamwear)->resolve(),
            'teamwear_categories' => TeamwearCategoryResource::collection($teamwearCategories)->resolve(),
            'schools' => SchoolResource::collection($schools)->resolve(),
            'content_blocks' => ContentBlockResource::collection($contentBlocks)->resolve(),
            'tags' => TagResource::collection($tags)->resolve(),
        ]);
    }
}
