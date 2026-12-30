<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Seller\Pump\Livewire\ChargerForm;
use Modules\Seller\Pump\Livewire\ChargerList;
use Modules\Seller\Pump\Livewire\FacilityForm;
use Modules\Seller\Pump\Livewire\FacilityList;
use Modules\Seller\Pump\Livewire\FuelForm;
use Modules\Seller\Pump\Livewire\FuelList;
use Modules\Seller\Pump\Livewire\PhotoForm;
use Modules\Seller\Pump\Livewire\PhotoList;

/*
 * Seller panel, Petrol Pump. Loaded by web.php inside every panel gate,
 * prefixed /seller/petrol-pump and named seller.pump.*. Every id is looked up
 * inside the open store, which must be a petrol pump (OpensPumpStore).
 */
Route::get('fuel-prices', FuelList::class)->name('fuels');
Route::get('fuel-prices/create', FuelForm::class)->name('fuels.create');
Route::get('fuel-prices/{id}/edit', FuelForm::class)->whereNumber('id')->name('fuels.edit');

Route::get('ev-chargers', ChargerList::class)->name('chargers');
Route::get('ev-chargers/create', ChargerForm::class)->name('chargers.create');
Route::get('ev-chargers/{id}/edit', ChargerForm::class)->whereNumber('id')->name('chargers.edit');

Route::get('facilities', FacilityList::class)->name('facilities');
Route::get('facilities/create', FacilityForm::class)->name('facilities.create');
Route::get('facilities/{id}/edit', FacilityForm::class)->whereNumber('id')->name('facilities.edit');

Route::get('photos', PhotoList::class)->name('photos');
Route::get('photos/create', PhotoForm::class)->name('photos.create');
Route::get('photos/{id}/edit', PhotoForm::class)->whereNumber('id')->name('photos.edit');
