<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Actions\SubscriptionCoupon\DeleteSubscriptionCouponAction;
use App\Actions\SubscriptionCoupon\SwitchSubscriptionCouponAction;
use App\Enums\CouponType;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SubscriptionCoupon;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Subscription\Livewire\Concerns\ImportsPlanCoupons;

/**
 * Plan coupons: discounts ZooneOne gives sellers on subscription plans. Store
 * coupons, which sellers give their customers, are the separate Store Coupons
 * screen.
 */
#[Layout('cuba.layouts.master')]
final class PlanCouponList extends DataTable
{
    use ImportsPlanCoupons;

    protected function tableQuery(): Builder
    {
        return app(SubscriptionCouponRepositoryContract::class)->listQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return $this->withImport(TableConfig::make('Plan coupons')
            ->columns([
                Column::text('code', 'Code')->sortable()->searchable(),
                Column::text('title', 'Title')->under('code')->searchable(),
                Column::badge('type', 'Type')->under('offer')->sortable(),
                Column::text('offer', 'Offer'),
                Column::text('plans_label', 'Plans')->clamp(),
                Column::date('starts_on', 'Starts')->sortable(),
                Column::date('ends_on', 'Ends')->under('starts_on', 'to')->sortable(),
                Column::number('uses_count', 'Used')->sortable(),
                Column::number('usage_limit', 'Total limit')->under('uses_count', 'of')->sortable(),
                Column::number('per_seller_limit', 'Per seller')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active'),
                Filter::select('type', 'Type', CouponType::options()),
                Filter::select('period', 'Period', ['open' => 'Open today', 'later' => 'Starts later', 'ended' => 'Ended'])->custom(),
            ])
            ->rowActions([
                RowAction::view('See who used it'),
                RowAction::edit(),
                RowAction::make('deactivate', 'Deactivate')->icon('pause')->variant('danger')
                    ->confirm('Deactivate this plan coupon?', 'Sellers can no longer use it. A payment already started keeps its price.', 'Deactivate')
                    ->visibleWhen(fn (SubscriptionCoupon $coupon): bool => $coupon->is_active),
                RowAction::make('activate', 'Activate')->icon('play')->variant('success')
                    ->confirm('Activate this plan coupon?', 'Sellers can use it within its dates and limits.', 'Activate')
                    ->visibleWhen(fn (SubscriptionCoupon $coupon): bool => ! $coupon->is_active),
                RowAction::delete()
                    ->confirm('Delete this plan coupon?', 'Nobody has used it, so it can be removed for good.', 'Delete')
                    ->visibleWhen(fn (SubscriptionCoupon $coupon): bool => (int) $coupon->uses_count === 0),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Code or title…')
            ->emptyMessage('No plan coupons yet. Create one to give sellers a discount on a subscription plan.')
            ->createButton('New plan coupon', 'admin.subscription.coupon.create')
            ->exportAs('plan-coupons'));
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        $today = IstDate::today()->toDateString();

        match ($value) {
            'open' => $query->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
                ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today)),
            'later' => $query->whereDate('starts_on', '>', $today),
            'ended' => $query->whereDate('ends_on', '<', $today),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $coupon = app(SubscriptionCouponRepositoryContract::class)->find($id);

        if ($coupon === null) {
            session()->flash('error', 'That plan coupon no longer exists.');

            return;
        }

        match ($key) {
            'view' => $this->redirectRoute('admin.subscription.coupon.uses', ['id' => $coupon->id], navigate: true),
            'edit' => $this->redirectRoute('admin.subscription.coupon.edit', ['id' => $coupon->id], navigate: true),
            'delete' => $this->deleteCoupon($coupon),
            default => $this->switchCoupon($coupon, $key === 'activate'),
        };
    }

    private function switchCoupon(SubscriptionCoupon $coupon, bool $active): void
    {
        app(SwitchSubscriptionCouponAction::class)->handle($coupon, $active);
        session()->flash('success', $coupon->code.' is '.($active ? 'active.' : 'deactivated.'));
    }

    private function deleteCoupon(SubscriptionCoupon $coupon): void
    {
        try {
            app(DeleteSubscriptionCouponAction::class)->handle($coupon);
            session()->flash('success', "{$coupon->code} was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Plan coupons',
            'breadcrumbs' => [['label' => 'Subscriptions'], ['label' => 'Plan coupons']],
        ]);
    }
}
