<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\Place\Livewire\PlaceForm;
use Modules\Admin\Place\Livewire\PlaceList;

/*
 * Nearby places shown on the storefront at /places. Required inside the
 * guarded group of web.php, so the admin prefix, name and middleware apply.
 */
Route::prefix('places')->name('place.')->group(function (): void {
    Route::get('/', PlaceList::class)->name('index');
    Route::get('create', PlaceForm::class)->name('create');
    Route::get('{id}/edit', PlaceForm::class)->whereNumber('id')->name('edit');
});
