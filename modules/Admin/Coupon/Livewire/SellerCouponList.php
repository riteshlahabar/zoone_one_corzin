<?php

declare(strict_types=1);

namespace Modules\Admin\Coupon\Livewire;

use App\Actions\Coupon\DeactivateCouponAction;
use App\Actions\Coupon\ReactivateCouponAction;
use App\Enums\CouponType;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;

/**
 * Every store's coupons. An admin can create one for a store (StoreCouponForm),
 * deactivate one for abuse and lift that block again; editing stays with the
 * seller.
 * Behind EnsureAdmin (also re-run on every Livewire call), and the actions
 * themselves refuse a non-admin.
 *
 * No import, on purpose: coupons are the seller's offer and the seller's
 * money; an admin bulk-writing them would be spending someone else's margin.
 */
#[Layout('cuba.layouts.master')]
final class SellerCouponList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(CouponRepositoryContract::class)->adminQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Seller coupons')
            ->columns([
                Column::view('image', 'Image', 'admin::coupon.thumb')->notExportable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('code', 'Code')->sortable()->searchable(),
                Column::text('title', 'Title')->under('code')->searchable(),
                Column::badge('type', 'Type')->under('offer')->sortable(),
                Column::badge('applies_to', 'Applies to')->under('offer')->sortable(),
                Column::text('offer', 'Offer'),
                Column::money('min_order_paise', 'Min order')->under('offer', 'Min order')->sortable(),
                Column::dateTime('starts_at', 'Starts')->sortable(),
                Column::dateTime('ends_at', 'Ends')->under('starts_at', 'to')->sortable(),
                Column::number('used_count', 'Used')->sortable(),
                Column::number('usage_limit', 'Limit')->under('used_count', 'of')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::dateTime('blocked_at', 'Deactivated by admin')->under('is_active', 'Deactivated by admin')->sortable(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active'),
                Filter::select('type', 'Type', CouponType::options()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
            ])
            ->rowActions([
                RowAction::make('deactivate', 'Deactivate')->icon('trash')->variant('danger')
                    ->confirm('Deactivate this coupon?', 'Customers can no longer use it, and the seller cannot switch it back on.', 'Deactivate')
                    ->visibleWhen(fn (Coupon $coupon): bool => ! $coupon->isBlocked()),
                RowAction::make('activate', 'Activate')->icon('play')->variant('success')
                    ->confirm('Activate this coupon?', 'Customers can use it again within its dates and limits, and the seller can edit it.', 'Activate')
                    ->visibleWhen(fn (Coupon $coupon): bool => $coupon->isBlocked()),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Store, code or title…')
            ->emptyMessage('No store coupons yet. Create one for a store.')
            ->createButton('New store coupon', 'admin.coupon.create')
            ->exportAs('seller-coupons');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $coupon = app(CouponRepositoryContract::class)->find($id);

        if (! in_array($key, ['deactivate', 'activate'], true) || $coupon === null) {
            session()->flash('error', 'That coupon no longer exists.');

            return;
        }

        if ($key === 'activate') {
            $wasBlocked = $coupon->isBlocked();
            app(ReactivateCouponAction::class)->handle($coupon, Auth::user());
            session()->flash($wasBlocked ? 'success' : 'error', $wasBlocked
                ? "{$coupon->code} is active again."
                : "{$coupon->code} is not deactivated by admin. Only the seller can switch it on.");

            return;
        }

        if ($coupon->isBlocked()) {
            session()->flash('success', "{$coupon->code} is already deactivated.");

            return;
        }

        app(DeactivateCouponAction::class)->handle($coupon, Auth::user());
        session()->flash('success', "{$coupon->code} was deactivated.");
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Seller coupons',
            'breadcrumbs' => [['label' => 'Marketing'], ['label' => 'Seller coupons']],
        ]);
    }
}
