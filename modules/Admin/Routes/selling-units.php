<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\SellingUnit\Livewire\SellingUnitForm;
use Modules\Admin\SellingUnit\Livewire\SellingUnitList;

/* What sellers pick after a quantity. Required from web.php inside the EnsureAdmin group. */
Route::prefix('selling-units')->name('selling-unit.')->group(function (): void {
    Route::get('/', SellingUnitList::class)->name('index');
    Route::get('create', SellingUnitForm::class)->name('create');
    Route::get('{id}/edit', SellingUnitForm::class)->whereNumber('id')->name('edit');
});
