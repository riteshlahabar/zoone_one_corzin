<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Seller\Lodging\Livewire\LodgingBookingDetail;
use Modules\Seller\Lodging\Livewire\LodgingBookingQueue;
use Modules\Seller\Lodging\Livewire\LodgingSettingsForm;
use Modules\Seller\Lodging\Livewire\RoomTypeForm;
use Modules\Seller\Lodging\Livewire\RoomTypeList;
use Modules\Seller\Lodging\Livewire\RoomView;

/*
 * Seller panel, Lodging. Loaded by web.php inside every panel gate, prefixed
 * /seller/lodging and named seller.lodging.*. Every id is looked up inside the
 * open store.
 */
Route::get('/', LodgingBookingQueue::class)->name('index');
Route::get('view', RoomView::class)->name('view');
Route::get('types', RoomTypeList::class)->name('types');
Route::get('types/create', RoomTypeForm::class)->name('types.create');
Route::get('types/{id}/edit', RoomTypeForm::class)->whereNumber('id')->name('types.edit');
Route::get('settings', LodgingSettingsForm::class)->name('settings');
Route::get('{id}', LodgingBookingDetail::class)->whereNumber('id')->name('show');
