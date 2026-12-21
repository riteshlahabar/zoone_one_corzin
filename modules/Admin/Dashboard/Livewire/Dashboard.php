<?php

declare(strict_types=1);

namespace Modules\Admin\Dashboard\Livewire;

use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Admin\Dashboard\PendingMoney;

/**
 * Point 60: real marketplace figures, nothing typed in. Vendor, store and
 * listing counts are as of now; orders, bookings, subscription revenue and
 * money are for the chosen period (today, this week, this month or a custom
 * range, in IST). Gross sales and platform revenue are shown apart. Payments
 * and refunds waiting on the admin are as of now (PendingMoney).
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

    /** The period may come from the address bar, so it is checked before the first render. */
    public function mount(): void
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            // Thrown on a page load it would redirect; kept, it shows beside the dates.
            $this->setErrorBag($e->validator->errors());
        }
    }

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
            // The two dates are read for a custom period only.
            'from' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d'],
            'to' => ['exclude_unless:period,custom', 'bail', 'required', 'date_format:Y-m-d',
                // Compared only with a start date that is one; otherwise that field has its own message.
                ...(CarbonImmutable::canBeCreatedFromFormat($this->from, IstDate::INPUT_DATE) ? ['after_or_equal:from'] : [])],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'from.required' => 'Choose the first day of the range.',
            'to.required' => 'Choose the last day of the range.',
            'from.date_format' => 'Choose a valid start date.',
            'to.date_format' => 'Choose a valid end date.',
            'to.after_or_equal' => 'The end date cannot be before the start date.',
            'period.in' => 'Choose one of the listed periods.',
        ];
    }

    public function render(): View
    {
        $dashboard = app(DashboardRepositoryContract::class);
        $pending = app(PendingMoney::class);
        [$from, $to] = $this->range();

        return view('admin::dashboard.index', [
            'rangeFrom' => $from,
            'rangeTo' => $to,
            'pendingTiles' => $pending->tiles(),
            'pendingPayouts' => $pending->payouts(5),
            'pendingRefunds' => $pending->refunds(5),
            'productsWaiting' => app(ProductApprovalRepositoryContract::class)->waitingCount(),
            'vendors' => $dashboard->vendorStats(),
            'catalogue' => $dashboard->catalogueStats(),
            'orders' => $dashboard->orderStats($from, $to),
            'subscriptions' => $dashboard->subscriptionStats($from, $to),
            'finance' => $dashboard->financeStats($from, $to),
            'newVendors' => $dashboard->newestPendingVendors(5),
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
            'custom' => [CarbonImmutable::parse($this->from, IstDate::TIMEZONE)->startOfDay(), CarbonImmutable::parse($this->to, IstDate::TIMEZONE)->endOfDay()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };
    }
}
