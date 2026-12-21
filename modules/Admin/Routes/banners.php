<?php

declare(strict_types=1);

use App\Enums\PageBannerPage;
use Illuminate\Support\Facades\Route;
use Modules\Admin\Banner\Livewire\HomeBannerForm;
use Modules\Admin\Banner\Livewire\HomeBannerList;
use Modules\Admin\Banner\Livewire\PageBannerForm;
use Modules\Admin\Banner\Livewire\PageBannerList;

/*
 * Storefront banners. Required inside the guarded group of web.php, so the
 * admin prefix, name and middleware apply.
 */

// Home hero banners shown on the storefront home page.
Route::prefix('banners')->name('banner.')->group(function (): void {
    Route::get('/', HomeBannerList::class)->name('index');
    Route::get('create', HomeBannerForm::class)->name('create');
    Route::get('{id}/edit', HomeBannerForm::class)->whereNumber('id')->name('edit');
});

// The top banner of five landing pages: a fixed list, so nothing to create or delete.
Route::prefix('page-banners')->name('page-banner.')->group(function (): void {
    Route::get('/', PageBannerList::class)->name('index');
    Route::get('{page}/edit', PageBannerForm::class)->whereIn('page', PageBannerPage::keys())->name('edit');
});
