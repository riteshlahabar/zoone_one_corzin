<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\Auth\Http\Controllers\LogoutController;
use Modules\Admin\Auth\Livewire\LoginForm;
use Modules\Admin\BookingQuestion\Livewire\BookingQuestions;
use Modules\Admin\Catalog\Livewire\ItemList;
use Modules\Admin\Catalog\Livewire\ItemModeration;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Commission\Livewire\CommissionSlabForm;
use Modules\Admin\Commission\Livewire\CommissionSlabList;
use Modules\Admin\Customer\Livewire\CustomerDetail;
use Modules\Admin\Customer\Livewire\CustomerList;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Http\Middleware\EnsureAdmin;
use Modules\Admin\Http\Middleware\ShareAdminNavigation;
use Modules\Admin\Order\Livewire\OrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Payout\Livewire\PayoutLedger;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Seller\Http\Controllers\SellerDocumentController;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Admin\Setting\Livewire\MailSettingsForm;
use Modules\Admin\Setting\Livewire\SystemSettings;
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
        // Services vertical (lane C): the questions a category asks at booking.
        Route::get('booking-questions', BookingQuestions::class)->name('booking-question.index');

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

        // Menu 6 — shared commission slabs. A per-seller override is edited at
        // admin.seller.commission, which closes the outgoing row as it opens
        // the new one; this group only ever writes shared slabs.
        Route::prefix('commission')->name('commission.')->group(function (): void {
            Route::get('/', CommissionSlabList::class)->name('index');
            Route::get('create', CommissionSlabForm::class)->name('create');
            Route::get('{id}/edit', CommissionSlabForm::class)->whereNumber('id')->name('edit');
        });

        // Menu 7 — orders across every store. Unscoped by design: the console
        // reaches every order, and EnsureAdmin above is what makes that safe.
        Route::prefix('orders')->name('order.')->group(function (): void {
            Route::get('/', OrderList::class)->name('index');
            Route::get('{id}', OrderDetail::class)->whereNumber('id')->name('show');
        });

        // Menu 8 — settlement. `run` is declared before `{id}` so the literal
        // segment is never swallowed by the numeric one.
        Route::prefix('settlements')->name('payout.')->group(function (): void {
            Route::get('/', PayoutLedger::class)->name('index');
            Route::get('run', SettlementRun::class)->name('run');
            Route::get('{id}', PayoutStatement::class)->whereNumber('id')->name('show');
        });

        // Menu 9 — customer accounts. The id is scoped to UserRole::Customer in
        // the repository, so a seller's or an admin's id here is a 404 and not
        // an account this screen could block.
        Route::prefix('customers')->name('customer.')->group(function (): void {
            Route::get('/', CustomerList::class)->name('index');
            Route::get('{id}', CustomerDetail::class)->whereNumber('id')->name('show');
        });

        // Menu 10 — GMV, orders and AOV over delivered orders, with the store
        // breakdown behind them.
        Route::get('reports/sales', SalesReport::class)->name('report.sales');

        // Menu 11 — where each operational setting lives, read-only. No
        // settings table: three of the four already have an owner and the
        // fourth, tax, has no column to configure.
        //
        // Mail is the exception that writes: the SMTP account is an operations
        // detail that carries no money, and login codes ride on it, so an
        // operator owns it from here rather than over SSH. Why that is a
        // different answer from the gateway keys is argued in the
        // create_mail_settings_table migration.
        Route::prefix('settings')->name('setting.')->group(function (): void {
            Route::get('/', SystemSettings::class)->name('index');
            Route::get('mail', MailSettingsForm::class)->name('mail');
        });
    });
});
