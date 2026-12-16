<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use App\Support\DailySeries;
use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Reports landing page: platform revenue (commission + subscriptions),
 * sales against the previous window, the daily trend, and the leaders.
 *
 * The window is a preset, never a free range, so the chart is always bounded
 * to a quarter at most and is bucketed in PHP without a large read.
 */
#[Layout('cuba.layouts.master')]
class ReportsOverview extends Component
{
    /** @var array<string, string> */
    public const RANGES = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        'month' => 'This month',
        'last-month' => 'Last month',
    ];

    #[Url(as: 'range', except: '30d')]
    public string $range = '30d';

    public function updatedRange(): void
    {
        if (! array_key_exists($this->range, self::RANGES)) {
            $this->range = '30d';
        }
    }

    public function render(): View
    {
        [$from, $to] = $this->window();
        $days = (int) $from->diffInDays($to) + 1;
        [$prevFrom, $prevTo] = [$from->subDays($days), $from->subSecond()];

        $sales = app(ReportRepositoryContract::class);
        $subs = app(SubscriptionReportRepositoryContract::class);
        $market = app(MarketplaceReportRepositoryContract::class);

        $orders = $sales->totals($from, $to);
        $previousOrders = $sales->totals($prevFrom, $prevTo);
        // GMV and commission are earned on completed bookings too, as on the dashboard.
        $totals = $orders->plus($sales->bookingTotals($from, $to));
        $previous = $previousOrders->plus($sales->bookingTotals($prevFrom, $prevTo));
        $subTotals = $subs->totals($from, $to);
        $customers = $market->customerTotals($from, $to);
        $platform = $totals->commission->add(Money::fromPaise($subTotals['revenuePaise']));

        return view('admin::report.overview', [
            'ranges' => self::RANGES,
            'windowLabel' => IstDate::date($from).' to '.IstDate::date($to),
            'kpis' => [
                ['label' => 'GMV', 'value' => $totals->gmv->format(), 'icon' => 'fa-chart-line', 'tone' => 'primary',
                    'hint' => $this->change($totals->gmv->toPaise(), $previous->gmv->toPaise())],
                ['label' => 'Platform revenue', 'value' => $platform->format(), 'icon' => 'fa-building-columns', 'tone' => 'success',
                    'hint' => 'Commission + subscriptions'],
                ['label' => 'Commission', 'value' => $totals->commission->format(), 'icon' => 'fa-percent', 'tone' => 'info',
                    'hint' => $this->change($totals->commission->toPaise(), $previous->commission->toPaise())],
                ['label' => 'Subscription revenue', 'value' => Money::fromPaise($subTotals['revenuePaise'])->format(), 'icon' => 'fa-crown', 'tone' => 'warning',
                    'hint' => $subTotals['running'].' plans running now'],
                ['label' => 'Delivered orders', 'value' => number_format($orders->orders), 'icon' => 'fa-bag-shopping', 'tone' => 'secondary',
                    'hint' => $this->change($orders->orders, $previousOrders->orders)],
                ['label' => 'Average order value', 'value' => $orders->averageOrderValue()->format(), 'icon' => 'fa-scale-balanced', 'tone' => 'dark'],
                ['label' => 'Buyers', 'value' => number_format($customers['buyers']), 'icon' => 'fa-users', 'tone' => 'danger',
                    'hint' => $customers['repeat'].' bought more than once'],
                ['label' => 'New customers', 'value' => number_format($customers['joined']), 'icon' => 'fa-user-plus', 'tone' => 'info'],
            ],
            'series' => DailySeries::build($from, $to, $sales->deliveredFigures($from, $to), $subs->confirmedIn($from, $to)),
            'topStores' => $sales->storeBreakdownQuery($from, $to)->orderByDesc('gmv_rupees')->limit(5)->get(),
            'topItems' => $market->itemQuery($from, $to)->orderByDesc('revenue_rupees')->limit(5)->get(),
            'pendingPlans' => $subTotals['pending'],
        ])->layoutData([
            'pageTitle' => 'Reports',
            'breadcrumbs' => [['label' => 'Reports'], ['label' => 'Overview']],
        ]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} IST instants, inclusive. */
    private function window(): array
    {
        $today = IstDate::today();
        $end = $today->endOfDay();

        return match ($this->range) {
            '7d' => [$today->subDays(6), $end],
            '90d' => [$today->subDays(89), $end],
            'month' => [$today->startOfMonth(), $end],
            'last-month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            default => [$today->subDays(29), $end],
        };
    }

    /** "▲ 12% vs previous period", or a plain note when there is nothing to compare. */
    private function change(int $now, int $before): string
    {
        if ($before === 0) {
            return $now === 0 ? 'No change vs previous period' : 'New vs previous period';
        }

        $pct = (int) round(($now - $before) * 100 / $before);

        return ($pct >= 0 ? '▲ ' : '▼ ').abs($pct).'% vs previous period';
    }
}
