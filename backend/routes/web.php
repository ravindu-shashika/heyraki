<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\ShopController;
use App\Http\Controllers\Store\WishlistController;
use App\Http\Middleware\AdminAuthenticate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

$clearConfigCache = function () {
    Artisan::call('config:clear');

    return response(trim(Artisan::output()) ?: 'Configuration cache cleared successfully.', 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
};

$storageLink = function () {
    // Hosts often disable symlink() — store files in public/storage as a real folder.
    $publicStorage = public_path('storage');
    $legacyStorage = storage_path('app/public');
    $notes = [];

    if (! is_dir($publicStorage)) {
        if (! mkdir($publicStorage, 0755, true) && ! is_dir($publicStorage)) {
            return response('Failed to create public/storage', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
        $notes[] = 'Created public/storage directory.';
    } else {
        $notes[] = 'public/storage already exists.';
    }

    // Keep a .gitignore so deploy tools don't wipe uploads
    $gitignore = $publicStorage.DIRECTORY_SEPARATOR.'.gitignore';
    if (! is_file($gitignore)) {
        file_put_contents($gitignore, "*\n!.gitignore\n");
        $notes[] = 'Wrote public/storage/.gitignore';
    }

    // Copy any older files from storage/app/public → public/storage
    if (is_dir($legacyStorage)) {
        $copied = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($legacyStorage, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $dest = $publicStorage.DIRECTORY_SEPARATOR.$iterator->getSubPathName();
            if ($item->isDir()) {
                if (! is_dir($dest)) {
                    mkdir($dest, 0755, true);
                }
                continue;
            }
            if (! is_file($dest)) {
                if (! is_dir(dirname($dest))) {
                    mkdir(dirname($dest), 0755, true);
                }
                if (@copy($item->getPathname(), $dest)) {
                    $copied++;
                }
            }
        }
        $notes[] = "Copied {$copied} file(s) from storage/app/public.";
    }

    $notes[] = 'OK — uploads use public/storage (no symlink needed).';
    $notes[] = 'Then open /api/config-clear once.';

    return response(implode("\n", $notes), 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
};

// Production (app in /api):
// https://heyraki.newgenideas.com/api/config-clear
// https://heyraki.newgenideas.com/api/storage-link
Route::get('/config-clear', $clearConfigCache);
Route::get('/api/config-clear', $clearConfigCache);
Route::get('/storage-link', $storageLink);
Route::get('/api/storage-link', $storageLink);

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart', [CartController::class, 'destroy'])->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/order/{order}', [CheckoutController::class, 'thankYou'])->name('checkout.thankyou');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/teamwear', [PageController::class, 'teamwear'])->name('teamwear');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'contactSubmit'])->name('contact.submit');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(AdminAuthenticate::class)->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('brands', AdminBrandController::class)->except(['show']);
        Route::resource('categories', AdminCategoryController::class)->except(['show']);
        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::delete('products/{product}/images/{image}', [AdminProductController::class, 'destroyImage'])
            ->name('products.images.destroy');
        Route::resource('banners', AdminBannerController::class)->except(['show']);
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    });
});
