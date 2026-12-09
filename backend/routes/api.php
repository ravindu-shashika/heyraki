<?php

use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ContentBlockController;
use App\Http\Controllers\Api\MemberAuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SchoolController;
use App\Http\Controllers\Api\StorefrontController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TeamwearCategoryController;
use App\Http\Controllers\Api\TeamwearController;
use App\Http\Controllers\Api\TeamwearPreorderController;
use App\Http\Middleware\AuthenticateMember;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['ok' => true, 'app' => config('app.name')]));

Route::get('/storefront', StorefrontController::class);

Route::get('/banners', [BannerController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/schools', [SchoolController::class, 'index']);
Route::get('/tags', [TagController::class, 'index']);
Route::get('/content-blocks', [ContentBlockController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/teamwear-categories', [TeamwearCategoryController::class, 'index']);
Route::get('/teamwear', [TeamwearController::class, 'index']);
Route::get('/teamwear/{slug}', [TeamwearController::class, 'show']);

Route::post('/teamwear-preorders', [TeamwearPreorderController::class, 'store']);
Route::get('/teamwear-preorders/{token}', [TeamwearPreorderController::class, 'show']);
Route::post('/teamwear-preorders/{token}/members', [TeamwearPreorderController::class, 'storeMember']);

Route::post('/members/register', [MemberAuthController::class, 'register']);
Route::post('/members/login', [MemberAuthController::class, 'login']);

Route::middleware(AuthenticateMember::class)->group(function () {
    Route::post('/members/logout', [MemberAuthController::class, 'logout']);
    Route::get('/members/me', [MemberAuthController::class, 'me']);
    Route::patch('/members/me', [MemberAuthController::class, 'updateProfile']);
    Route::put('/members/password', [MemberAuthController::class, 'updatePassword']);
    Route::get('/members/orders', [MemberAuthController::class, 'orders']);
});

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{order}', [OrderController::class, 'show']);
