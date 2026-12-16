<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\BookingStatus;
use App\Enums\CommissionStage;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/**
 * Requirement 12.3: bookings report, CSV export. Point 79: commission is earned
 * on a completed booking, estimated on an open one, and nothing on a cancelled one.
 */
#[Layout('cuba.layouts.master')]
class BookingReport extends DataTable
{
    use ReadsReportWindow;

    protected function windowKey(): string
    {
        return 'scheduled';
    }

    protected function tableQuery(): Builder
    {
        return $this->window(app(BookingRepositoryContract::class)->reportQuery());
    }

    private function window(Builder $q): Builder
    {
        return $q->when($this->from(), fn (Builder $q, $d) => $q->where('starts_at', '>=', $d))
            ->when($this->to(), fn (Builder $q, $d) => $q->where('starts_at', '<=', $d));
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Bookings report')
            ->columns([
                Column::text('reference', 'Booking')->sortable()->searchable(),
                Column::text('service_name', 'Service')->clamp()->searchable(),
                Column::text('seller.store_name', 'Provider')->under('service_name')->searchable(),
                Column::dateTime('starts_at', 'Scheduled')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('payment_method', 'Payment')->under('status'),
                Column::text('total_label', 'Total')->sortable('total_paise')->alignEnd(),
                Column::badge('commission_stage', 'Commission status')->under('shown_commission_paise'),
                Column::money('shown_commission_paise', 'Commission')->sortable(),
                Column::money('shown_payout_paise', 'Provider earns')->sortable(),
            ])
            ->filters([
                Filter::dateRange('scheduled', 'Scheduled between')->custom(),
                Filter::select('status', 'Status', BookingStatus::options()),
                Filter::select('seller_id', 'Provider', app(SellerRepositoryContract::class)->sellerOptions()),
            ])
            ->defaultSort('starts_at', 'desc')->perPage(25)
            ->emptyMessage('No bookings in this window.')
            ->exportAs('bookings-report');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $base = fn () => $this->window(Booking::query());
        $completed = $base()->inCommissionStage(CommissionStage::Earned);

        return view('admin::report.page', [
            'active' => 'bookings', 'config' => $config, 'rows' => $this->rows($config), 'windowLabel' => $this->windowLabel(),
            'kpis' => [
                ['label' => 'Bookings', 'value' => (string) $base()->count(), 'icon' => 'fa-calendar-check', 'tone' => 'primary'],
                ['label' => 'Completed', 'value' => (string) (clone $completed)->count(), 'icon' => 'fa-circle-check', 'tone' => 'success'],
                ['label' => 'Cancelled / declined', 'value' => (string) $base()->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::Declined->value])->count(), 'icon' => 'fa-ban', 'tone' => 'danger'],
                ['label' => 'Commission earned', 'value' => Money::fromDecimal((string) (clone $completed)->sum('commission'))->format(), 'icon' => 'fa-percent', 'tone' => 'info', 'hint' => 'Completed bookings only'],
            ],
        ])->layoutData(['pageTitle' => 'Bookings report', 'breadcrumbs' => [['label' => 'Reports', 'route' => 'admin.report.overview'], ['label' => 'Bookings']]]);
    }
}
