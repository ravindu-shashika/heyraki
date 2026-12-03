<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\WishlistService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CartService::class);
        $this->app->singleton(WishlistService::class);
    }

    public function boot(): void
    {
        // MariaDB/InnoDB utf8mb4 index length limit
        Schema::defaultStringLength(191);

        View::composer('storefront.*', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
            $view->with('wishlistCount', app(WishlistService::class)->count());
            $view->with('wishlistIds', app(WishlistService::class)->ids());
        });

        View::composer('storefront.partials.*', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
            $view->with('wishlistCount', app(WishlistService::class)->count());
            $view->with('wishlistIds', app(WishlistService::class)->ids());
        });

        View::composer('layouts.storefront', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
            $view->with('wishlistCount', app(WishlistService::class)->count());
            $view->with('wishlistIds', app(WishlistService::class)->ids());
        });
    }
}
