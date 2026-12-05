<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\Auth\Http\Controllers\LogoutController;
use Modules\Admin\Auth\Livewire\LoginForm;
use Modules\Admin\Catalog\Livewire\ItemList;
use Modules\Admin\Catalog\Livewire\ItemModeration;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Http\Middleware\EnsureAdmin;
use Modules\Admin\Http\Middleware\ShareAdminNavigation;
use Modules\Admin\Seller\Http\Controllers\SellerDocumentController;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryForm;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryList;

/*
 * The admin panel. Sign-in is always /admin/login; every other route sits
 * behind EnsureAdmin, so no panel screen is reachable unauthenticated.
 */
Route::prefix('admin')->name('admin.')->group(function (): void {

    Route::middleware('guest')->group(function (): void {
        Route::get('login', LoginForm::class)->name('login');
    });

    Route::post('logout', LogoutController::class)
        ->middleware('auth')
        ->name('logout');

    Route::middleware([EnsureAdmin::class, ShareAdminNavigation::class])->group(function (): void {

        Route::get('/', Dashboard::class)->name('dashboard');

        // Menu 1 — verticals
        Route::prefix('super-categories')->name('super-category.')->group(function (): void {
            Route::get('/', SuperCategoryList::class)->name('index');
            Route::get('create', SuperCategoryForm::class)->name('create');
            Route::get('{id}/edit', SuperCategoryForm::class)->whereNumber('id')->name('edit');
        });

        // Menu 2 — categories
        Route::prefix('categories')->name('category.')->group(function (): void {
            Route::get('/', CategoryList::class)->name('index');
            Route::get('create', CategoryForm::class)->name('create');
            Route::get('{id}/edit', CategoryForm::class)->whereNumber('id')->name('edit');
        });

        // Menu 3 — sellers
        Route::prefix('sellers')->name('seller.')->group(function (): void {
            Route::get('/', SellerList::class)->name('index');
            Route::get('{id}', SellerReview::class)->whereNumber('id')->name('review');
            Route::get('{id}/zone', SellerZoneForm::class)->whereNumber('id')->name('zone');
            Route::get('{id}/commission', SellerCommissionForm::class)
                ->whereNumber('id')
                ->name('commission');
            Route::get('{seller}/documents/{document}', SellerDocumentController::class)
                ->whereNumber(['seller', 'document'])
                ->name('document');
        });

        // Menu 5 — the catalog across every store
        Route::prefix('items')->name('item.')->group(function (): void {
            Route::get('/', ItemList::class)->name('index');
            Route::get('{id}', ItemModeration::class)->whereNumber('id')->name('moderate');
        });
    });
});
