<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Middleware\AdminAuthenticate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
| Production lives in the /api folder, e.g. APP_URL=https://heyraki.newgenideas.com/api
| Local uses APP_URL=http://127.0.0.1:8000 (no path prefix).
|
| API JSON:   /api/categories          (local: prefix "api"; prod folder: no second api)
| Admin UI:   /admin/login             (local)
|             /api/admin/login         (production subdirectory)
*/
$subdir = trim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
$adminPrefix = $subdir !== '' ? $subdir.'/admin' : 'admin';

$clearConfigCache = function () {
    Artisan::call('config:clear');

    return response(trim(Artisan::output()) ?: 'Configuration cache cleared successfully.', 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
};

$storageLink = function () {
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

    $gitignore = $publicStorage.DIRECTORY_SEPARATOR.'.gitignore';
    if (! is_file($gitignore)) {
        file_put_contents($gitignore, "*\n!.gitignore\n");
        $notes[] = 'Wrote public/storage/.gitignore';
    }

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

// Host helpers (no cPanel terminal)
Route::get('/config-clear', $clearConfigCache);
Route::get('/api/config-clear', $clearConfigCache);
Route::get('/storage-link', $storageLink);
Route::get('/api/storage-link', $storageLink);

// Root → admin login (local `/` and production `/api`)
Route::get('/', fn () => redirect()->route('admin.login'));
if ($subdir !== '') {
    Route::get('/'.$subdir, fn () => redirect()->route('admin.login'));
}

Route::prefix($adminPrefix)->name('admin.')->group(function () {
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
