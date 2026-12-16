<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * Every store: catalog size, what it sold in the window, the commission it
 * paid, and the plan it is on. Status and vertical are plain column compares
 * on sellers, so the kit applies them; only the window and plan are custom.
 */
#[Layout('cuba.layouts.master')]
class SellerReport extends DataTable
{
    use ReadsReportWindow;

    /** @var array<string, string> */
    private const PLAN = ['on' => 'On a running plan', 'off' => 'No running plan'];

    protected function tableQuery(): Builder
    {
        return app(MarketplaceReportRepositoryContract::class)->sellerQuery($this->from(), $this->to());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Sellers')
            ->columns([
                Column::text('store_name', 'Store')->clamp()->sortable()->searchable(),
                Column::text('category.name', 'Category')->under('store_name'),
                Column::text('city', 'City')->under('store_name')->sortable()->searchable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('runningSubscription.plan_name', 'Plan')->under('status'),
                Column::number('live_items_count', 'Live items')->sortable(),
                Column::number('items_count', 'All items')->under('live_items_count', 'of')->sortable(),
                Column::number('delivered_count', 'Orders')->sortable(),
                Column::number('booked_count', 'Bookings')->sortable(),
                Column::money('gmv_paise', 'GMV')->sortable(),
                Column::money('commission_paise', 'Commission')->under('gmv_paise', 'Commission')->sortable(),
                Column::date('created_at', 'Joined')->sortable(),
            ])
            ->filters([
                Filter::dateRange('delivered', 'Sales between')->custom(),
                Filter::select('status', 'Status', SellerStatus::options()),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
                Filter::select('plan', 'Plan', self::PLAN)->custom()->placeholder('Any'),
            ])
            ->defaultSort('gmv_paise', 'desc')
            ->perPage(25)
            ->searchPlaceholder('Store or city…')
            ->emptyMessage('No stores match these filters.')
            ->exportAs('seller-report');
    }

    /** Only the plan filter needs a hand; the window is read in tableQuery(). */
    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'business_type' && ($type = BusinessType::tryFrom((string) $value)) !== null) {
            $query->ofBusinessType($type);

            return;
        }

        if ($key !== 'plan' || ! in_array($value, ['on', 'off'], true)) {
            return;
        }

        $running = fn (Builder $q) => $q->runningAt(now());

        $value === 'on'
            ? $query->whereHas('subscriptions', $running)
            : $query->whereDoesntHave('subscriptions', $running);
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $totals = app(MarketplaceReportRepositoryContract::class)->sellerTotals($this->from(), $this->to());

        return view('admin::report.page', [
            'active' => 'sellers',
            'config' => $config,
            'rows' => $this->rows($config),
            'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Stores', 'value' => number_format($totals['stores']), 'icon' => 'fa-store', 'tone' => 'primary'],
                ['label' => 'Approved', 'value' => number_format($totals['approved']), 'icon' => 'fa-circle-check', 'tone' => 'success'],
                ['label' => 'On a running plan', 'value' => number_format($totals['onPlan']), 'icon' => 'fa-crown', 'tone' => 'warning',
                    'hint' => max(0, $totals['approved'] - $totals['onPlan']).' approved without one'],
                ['label' => 'Selling in window', 'value' => number_format($totals['selling']), 'icon' => 'fa-cart-shopping', 'tone' => 'info',
                    'hint' => 'Delivered an order or completed a booking'],
            ],
        ])->layoutData([
            'pageTitle' => 'Seller report',
            'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Sellers']],
        ]);
    }
}
