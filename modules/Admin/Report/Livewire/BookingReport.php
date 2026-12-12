<?php

declare(strict_types=1);

namespace Modules\Admin\Report\Livewire;

use App\Enums\BookingStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Booking;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Admin\Report\Livewire\Concerns\ReadsReportWindow;

/** Requirement 12.3: bookings report, CSV export. */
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
        return $this->window(Booking::query()->with('seller:id,seller_account_id,is_published,store_name'));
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
                Column::text('service_name', 'Service')->searchable(),
                Column::text('seller.store_name', 'Provider')->searchable(),
                Column::dateTime('starts_at', 'Scheduled')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('payment_method', 'Payment'),
                Column::money('total_paise', 'Total')->sortable(),
                Column::money('commission_paise', 'Commission')->sortable(),
                Column::money('seller_payout_paise', 'Provider earns')->sortable(),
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
        $completed = $base()->where('status', BookingStatus::Completed->value);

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
