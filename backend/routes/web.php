<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\SchoolController as AdminSchoolController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ContentBlockController as AdminContentBlockController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Admin\SubcategoryController as AdminSubcategoryController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\TeamwearCategoryController as AdminTeamwearCategoryController;
use App\Http\Controllers\Admin\TeamwearController as AdminTeamwearController;
use App\Http\Controllers\Admin\TeamwearPreorderController as AdminTeamwearPreorderController;
use App\Http\Controllers\Admin\TeamwearSubcategoryController as AdminTeamwearSubcategoryController;
use App\Http\Middleware\AdminAuthenticate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
| Admin / helpers: /admin/login, /config-clear
| Production browser URLs (APP_URL=…/api + index.php base path):
|   Admin  → https://heyraki.newgenideas.com/api/admin/login
|   API    → https://heyraki.newgenideas.com/api/api/...   (separate apiPrefix)
*/

$clearConfigCache = function () {
    $notes = [];
    foreach (['config:clear', 'route:clear', 'view:clear'] as $cmd) {
        Artisan::call($cmd);
        $notes[] = $cmd.': '.(trim(Artisan::output()) ?: 'ok');
    }

    return response(implode("\n", $notes), 200)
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

// Host helpers (browser URLs: /api/config-clear on production)
Route::get('/config-clear', $clearConfigCache);
Route::get('/storage-link', $storageLink);

// Member join lives on the Next storefront — redirect if someone hits Laravel
Route::get('/teamwear/join', function (\Illuminate\Http\Request $request) {
    $frontend = rtrim((string) config('app.frontend_url'), '/');
    $app = rtrim((string) config('app.url'), '/');
    $query = $request->getQueryString();
    $path = '/teamwear/join'.($query ? '?'.$query : '');
    $target = ($frontend !== '' ? $frontend : 'http://localhost:3000').$path;

    if ($frontend !== '' && $frontend !== $app) {
        return redirect()->away($frontend.$path);
    }

    return response(
        "Teamwear join is served by the storefront.\n".
        "Set FRONTEND_URL in backend/.env to your storefront origin (e.g. https://heyraki.newgenideas.com).\n".
        "Then open: {$target}\n".
        "After changing .env on production, open /api/config-clear (or run php artisan config:clear).\n",
        404
    )->header('Content-Type', 'text/plain; charset=UTF-8');
});

Route::get('/', fn () => redirect()->route('admin.login'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(AdminAuthenticate::class)->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('brands', AdminBrandController::class)->except(['show']);
        Route::resource('categories', AdminCategoryController::class)->except(['show']);
        Route::resource('subcategories', AdminSubcategoryController::class)->except(['show']);
        Route::resource('tags', AdminTagController::class)->except(['show']);
        Route::resource('stores', AdminStoreController::class)->except(['show']);
        Route::resource('schools', AdminSchoolController::class)->except(['show']);
        Route::resource('teamwear-categories', AdminTeamwearCategoryController::class)->except(['show']);
        Route::resource('teamwear-subcategories', AdminTeamwearSubcategoryController::class)->except(['show']);
        Route::resource('teamwear', AdminTeamwearController::class)->except(['show']);
        Route::delete('teamwear/{teamwear}/images/{image}', [AdminTeamwearController::class, 'destroyImage'])
            ->name('teamwear.images.destroy');
        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::delete('products/{product}/images/{image}', [AdminProductController::class, 'destroyImage'])
            ->name('products.images.destroy');
        Route::delete('products/{product}/images', [AdminProductController::class, 'destroyImages'])
            ->name('products.images.destroy-many');
        Route::resource('banners', AdminBannerController::class)->except(['show']);
        Route::get('content-blocks', [AdminContentBlockController::class, 'index'])->name('content-blocks.index');
        Route::get('content-blocks/pages/{group}', [AdminContentBlockController::class, 'editPage'])->name('content-blocks.pages.edit');
        Route::put('content-blocks/pages/{group}', [AdminContentBlockController::class, 'updatePage'])->name('content-blocks.pages.update');
        Route::get('content-blocks/{content_block}/edit', [AdminContentBlockController::class, 'edit'])->name('content-blocks.edit');
        Route::put('content-blocks/{content_block}', [AdminContentBlockController::class, 'update'])->name('content-blocks.update');
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');

        Route::get('members', [AdminMemberController::class, 'index'])->name('members.index');
        Route::get('members/{member}', [AdminMemberController::class, 'show'])->name('members.show');

        Route::get('preorders', [AdminTeamwearPreorderController::class, 'index'])->name('preorders.index');
        Route::get('preorders/{preorder}', [AdminTeamwearPreorderController::class, 'show'])->name('preorders.show');
        Route::patch('preorders/{preorder}/status', [AdminTeamwearPreorderController::class, 'updateStatus'])->name('preorders.status');
        Route::patch('preorders/{preorder}/quantity', [AdminTeamwearPreorderController::class, 'updateQuantity'])->name('preorders.quantity');
        Route::patch('preorders/{preorder}/collect-fields', [AdminTeamwearPreorderController::class, 'updateCollectFields'])->name('preorders.collect-fields');
    });
});
