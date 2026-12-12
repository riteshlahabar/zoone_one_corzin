<?php

declare(strict_types=1);

namespace Modules\Admin\Dashboard\Livewire;

use App\Enums\SellerStatus;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Point 60: real marketplace figures, nothing typed in. Vendor, store and
 * listing counts are as of now; orders, bookings, subscription revenue and
 * money are for the chosen period (today, this week, this month or a custom
 * range, in IST). Gross sales and platform revenue are shown apart.
 */
#[Layout('cuba.layouts.master')]
class Dashboard extends Component
{
    private const PERIODS = ['today', 'week', 'month', 'custom'];

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to'], true)) {
            $this->period = 'custom';
        }

        $this->validate();
    }

    /** @return array<string, list<string>> */
    protected function rules(): array
    {
        return [
            'period' => ['required', 'in:'.implode(',', self::PERIODS)],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'from.required_if' => 'Choose the first day of the range.',
            'to.required_if' => 'Choose the last day of the range.',
            'from.date_format' => 'Choose a valid start date.',
            'to.date_format' => 'Choose a valid end date.',
            'to.after_or_equal' => 'The end date cannot be before the start date.',
            'period.in' => 'Choose one of the listed periods.',
        ];
    }

    public function render(): View
    {
        $dashboard = app(DashboardRepositoryContract::class);
        [$from, $to] = $this->range();

        return view('admin::dashboard.index', [
            'rangeFrom' => $from,
            'rangeTo' => $to,
            'vendors' => $dashboard->vendorStats(),
            'catalogue' => $dashboard->catalogueStats(),
            'orders' => $dashboard->orderStats($from, $to),
            'subscriptions' => $dashboard->subscriptionStats($from, $to),
            'finance' => $dashboard->financeStats($from, $to),
            'newSellers' => app(SellerRepositoryContract::class)->latestRegistered(5),
            'pendingStatus' => SellerStatus::Pending,
        ]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} Start and end of the period in IST. */
    private function range(): array
    {
        $now = CarbonImmutable::now(IstDate::TIMEZONE);
        $valid = $this->getErrorBag()->isEmpty();

        return match ($valid ? $this->period : 'month') {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'week' => [$now->startOfWeek(), $now->endOfWeek()],
            'custom' => $this->from !== '' && $this->to !== ''
                ? [CarbonImmutable::parse($this->from, IstDate::TIMEZONE)->startOfDay(), CarbonImmutable::parse($this->to, IstDate::TIMEZONE)->endOfDay()]
                : [$now->startOfMonth(), $now->endOfMonth()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };
    }
}
