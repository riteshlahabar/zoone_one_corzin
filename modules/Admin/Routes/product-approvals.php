<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalList;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalReview;

/*
 * New products and changes to live ones, waiting for ZooneOne. Required from
 * web.php inside the EnsureAdmin group; the Actions check the role again.
 */
Route::prefix('product-approvals')->name('product-approval.')->group(function (): void {
    Route::get('/', ProductApprovalList::class)->name('index');
    Route::get('{id}', ProductApprovalReview::class)->whereNumber('id')->name('show');
});
