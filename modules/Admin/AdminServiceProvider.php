<?php

declare(strict_types=1);

namespace Modules\Admin;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Admin\Auth\Livewire\LoginForm;
use Modules\Admin\Catalog\Livewire\ItemList;
use Modules\Admin\Catalog\Livewire\ItemModeration;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Commission\Livewire\CommissionSlabForm;
use Modules\Admin\Commission\Livewire\CommissionSlabList;
use Modules\Admin\Customer\Livewire\CustomerDetail;
use Modules\Admin\Customer\Livewire\CustomerList;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Order\Livewire\OrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Payout\Livewire\PayoutLedger;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Admin\Setting\Livewire\SystemSettings;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryForm;
use Modules\Admin\SuperCategory\Livewire\SuperCategoryList;

/**
 * One provider for the Admin module. Presentation only — it registers routes,
 * views and Livewire components, and knows nothing about the other modules.
 */
class AdminServiceProvider extends ServiceProvider
{
    /** @var array<string, class-string> alias => component */
    private const COMPONENTS = [
        'admin.login-form' => LoginForm::class,
        'admin.dashboard' => Dashboard::class,
        'admin.super-category-list' => SuperCategoryList::class,
        'admin.super-category-form' => SuperCategoryForm::class,
        'admin.category-list' => CategoryList::class,
        'admin.category-form' => CategoryForm::class,
        'admin.item-list' => ItemList::class,
        'admin.item-moderation' => ItemModeration::class,
        'admin.seller-list' => SellerList::class,
        'admin.seller-review' => SellerReview::class,
        'admin.seller-zone-form' => SellerZoneForm::class,
        'admin.seller-commission-form' => SellerCommissionForm::class,
        'admin.commission-slab-list' => CommissionSlabList::class,
        'admin.commission-slab-form' => CommissionSlabForm::class,
        'admin.order-list' => OrderList::class,
        'admin.order-detail' => OrderDetail::class,
        'admin.payout-ledger' => PayoutLedger::class,
        'admin.settlement-run' => SettlementRun::class,
        'admin.payout-statement' => PayoutStatement::class,
        'admin.customer-list' => CustomerList::class,
        'admin.customer-detail' => CustomerDetail::class,
        'admin.sales-report' => SalesReport::class,
        'admin.system-settings' => SystemSettings::class,
    ];

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        // One admin:: namespace across every module folder's Views directory.
        $this->loadViewsFrom($this->viewPaths(), 'admin');

        foreach (self::COMPONENTS as $alias => $component) {
            Livewire::component($alias, $component);
        }
    }

    /** @return list<string> */
    private function viewPaths(): array
    {
        $paths = glob(__DIR__.'/*/Views', GLOB_ONLYDIR);

        return $paths === false ? [] : $paths;
    }
}
