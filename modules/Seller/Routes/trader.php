<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Seller\Trader\Livewire\TraderDetailsForm;
use Modules\Seller\Trader\Livewire\TraderProductForm;
use Modules\Seller\Trader\Livewire\TraderProductList;

/*
 * Seller panel, Market Yard. Loaded by web.php inside every panel gate,
 * prefixed /seller/trader and named seller.trader.*. Every id is looked up
 * inside the open store.
 */
Route::get('details', TraderDetailsForm::class)->name('details');
Route::get('products', TraderProductList::class)->name('products');
Route::get('products/create', TraderProductForm::class)->name('products.create');
Route::get('products/{id}/edit', TraderProductForm::class)->whereNumber('id')->name('products.edit');
