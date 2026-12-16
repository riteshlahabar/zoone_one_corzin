<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SubscriptionCoupon;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/**
 * Who used one plan coupon, when, and with what amount. Read-only: a use is
 * written by a paid plan, so there is nothing to import.
 */
#[Layout('cuba.layouts.master')]
final class PlanCouponUses extends DataTable
{
    #[Locked]
    public int $couponId = 0;

    /** Optional only to stay a legal override of DataTable::mount(). */
    public function mount(?int $id = null): void
    {
        $this->couponId = (int) $id;
        $this->coupon();

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(SubscriptionCouponRepositoryContract::class)->usesQuery($this->couponId);
    }

    protected function tableConfig(): TableConfig
    {
        $code = $this->coupon()->code;

        return TableConfig::make("Plan coupon {$code}: used by")
            ->columns([
                Column::dateTime('coupon_used_at', 'Used on (IST)')->sortable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('plan_name', 'Plan')->sortable()->searchable(),
                Column::money('plan_price_paise', 'Plan price'),
                Column::money('coupon_discount_paise', 'Discount')->sortable(),
                Column::money('price_paise', 'Paid')->sortable(),
                Column::badge('state', 'Subscription')->sortable('status'),
            ])
            ->rowActions([RowAction::view('Open subscription')])
            ->defaultSort('coupon_used_at', 'desc')
            ->searchPlaceholder('Store or plan…')
            ->emptyMessage('No seller has paid with this coupon yet.')
            ->exportAs('plan-coupon-'.strtolower($code).'-uses');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $this->redirectRoute('admin.subscription.show', ['id' => $id], navigate: true);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Plan coupon uses',
            'breadcrumbs' => [['label' => 'Plan coupons', 'route' => 'admin.subscription.coupon.index'], ['label' => $this->coupon()->code]],
        ]);
    }

    private function coupon(): SubscriptionCoupon
    {
        return app(SubscriptionCouponRepositoryContract::class)->find($this->couponId) ?? abort(404);
    }
}
