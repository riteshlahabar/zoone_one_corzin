<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Seller\Auth\Livewire\ApprovalStatus;
use Modules\Seller\Auth\Livewire\Login;
use Modules\Seller\Http\Controllers\LogoutController;
use Modules\Seller\Shell\Livewire\Dashboard;

/*
 * Seller panel. Prefixed /seller and named seller.* by SellerServiceProvider.
 *
 * Three layers of gate, outside in:
 *   guest        — the login screen only
 *   seller.role  — a signed-in, active seller account
 *   seller.approved — a store that may actually trade
 *
 * Screens still to come are deliberately absent rather than stubbed; the
 * sidebar drops any menu item whose route is not registered yet.
 */

Route::middleware('guest')->group(function (): void {
    Route::get('login', Login::class)->name('login');
});

Route::middleware(['auth', 'seller.role', 'seller.menu'])->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');

    // Reachable at any status — this is where a pending store is sent.
    Route::get('status', ApprovalStatus::class)->name('status');

    Route::middleware('seller.approved')->group(function (): void {
        Route::get('/', Dashboard::class)->name('dashboard');
    });
});
