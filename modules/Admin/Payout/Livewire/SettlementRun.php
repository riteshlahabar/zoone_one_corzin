<?php

declare(strict_types=1);

namespace Modules\Admin\Payout\Livewire;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Exceptions\PayoutBlockedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Order;
use App\Models\Payout;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;

/**
 * Menu 8 — a settlement run for one store and one period.
 *
 * One store at a time, not "settle everything": a run is an operator claiming
 * they are about to send money, and the orders it will cover have to be in
 * front of them when they claim it. The preview panel is that list.
 *
 * The screen computes nothing. It collects a store and two dates, hands them to
 * SettlementPeriod and BuildSettlementAction, and reports what came back —
 * every figure on the payout is copied from the orders' own snapshots.
 *
 * Only stores with something unsettled are offered, because a run against any
 * other store can only raise "nothing to settle".
 */
#[Layout('cuba.layouts.master')]
class SettlementRun extends ResourceForm
{
    public function mount(): void
    {
        $this->form = $this->blankForm();

        // Default to the month that has finished, which is the period a
        // settlement run is almost always for.
        $lastMonth = IstDate::today()->subMonth();

        $this->fillForm([
            'period_from' => $lastMonth->startOfMonth()->format(IstDate::INPUT_DATE),
            'period_to' => $lastMonth->endOfMonth()->format(IstDate::INPUT_DATE),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Settlement run')
            ->subtitle('Turns one store’s unsettled delivered orders in a finished period into one settlement. Nothing is sent to a bank here — the transfer is confirmed on the statement afterwards.')
            ->section('What to settle', [
                Field::select('seller_id', 'Store', $this->storeOptions())
                    ->required()->width(4)
                    ->placeholder($this->storeOptions() === [] ? 'Nothing to settle' : 'Choose a store')
                    ->hint('Only stores with a delivered order no settlement has claimed.'),
                Field::date('period_from', 'Period from')->required()->width(4)
                    ->hint('Indian calendar days, inclusive at both ends.'),
                Field::date('period_to', 'Period to')->required()->width(4)
                    ->hint('Must already be in the past — a period still running would settle orders still arriving in it.'),
            ])
            ->section('What this will cover', [
                Field::view('preview', 'Orders in this period', 'admin::payout.run-preview'),
            ])
            ->submitLabel('Build settlement')
            ->cancelRoute('admin.payout.index');
    }

    protected function rules(): array
    {
        return [
            'form.seller_id' => ['required', 'integer', 'exists:sellers,id'],
            'form.period_from' => ['required', 'date_format:Y-m-d'],
            'form.period_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:form.period_from'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.seller_id.required' => 'Choose the store this settlement is for.',
            'form.seller_id.exists' => 'That store no longer exists.',
            'form.period_from.required' => 'Choose the first day of the period.',
            'form.period_from.date_format' => 'Pick the start date from the calendar.',
            'form.period_to.required' => 'Choose the last day of the period.',
            'form.period_to.date_format' => 'Pick the end date from the calendar.',
            'form.period_to.after_or_equal' => 'The period ends on or after the day it starts.',
        ];
    }

    protected function persist(): ?string
    {
        $seller = app(SellerRepositoryContract::class)->find((int) $this->form['seller_id']);

        if ($seller === null) {
            $this->addError('form.seller_id', 'That store no longer exists.');

            return null;
        }

        try {
            $payout = app(BuildSettlementAction::class)->handle($seller, $this->period());
        } catch (PayoutBlockedException $e) {
            // Every one of these is about the dates or the store the operator
            // chose, so it belongs on a field rather than in a flash banner.
            $this->addError($this->fieldFor($e), $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash(
            'success',
            "Settlement #{$payout->id} is built: ".$this->lineSummary($payout)
            ." worth {$payout->net()->format()} to {$seller->store_name}. Confirm the transfer on its statement.",
        );

        return route('admin.payout.show', ['id' => $payout->id]);
    }

    /**
     * Which field a refusal belongs on. "Nothing to settle" and "already built"
     * are both really about the store-and-period pair; the period is what an
     * operator changes first, so that is where the message goes.
     */
    private function fieldFor(PayoutBlockedException $e): string
    {
        return str_contains($e->getMessage(), 'no unsettled delivered orders')
            ? 'form.seller_id'
            : 'form.period_to';
    }

    /** @throws PayoutBlockedException */
    private function period(): SettlementPeriod
    {
        return SettlementPeriod::between(
            (string) $this->form['period_from'],
            (string) $this->form['period_to'],
        );
    }

    /**
     * The orders this run would cover, read by the preview partial. Empty until
     * a store is chosen, and empty again if the dates do not make a period.
     *
     * @return Collection<int, Order>
     */
    public function preview(): Collection
    {
        $sellerId = (int) ($this->form['seller_id'] ?? 0);

        if ($sellerId === 0) {
            return collect();
        }

        try {
            $period = $this->period();
        } catch (PayoutBlockedException) {
            return collect();
        }

        return app(OrderRepositoryContract::class)
            ->unsettledDeliveredQuery($sellerId, $period->from(), $period->to())
            ->get();
    }

    /** What the preview adds up to — the same column BuildSettlementAction sums. */
    public function previewNet(): Money
    {
        return Money::fromPaise(
            (int) $this->preview()->sum('seller_payout_paise'),
        );
    }

    /** @return array<int, string> */
    /** "2 orders and 1 booking" — a settlement can hold both (requirement 9.3). */
    private function lineSummary(Payout $payout): string
    {
        $bookings = $payout->lines()->whereNotNull('booking_id')->count();
        $orders = $payout->orders_count - $bookings;

        return collect([
            $orders > 0 ? $orders.' '.str('order')->plural($orders) : null,
            $bookings > 0 ? $bookings.' '.str('booking')->plural($bookings) : null,
        ])->filter()->implode(' and ');
    }

    private function storeOptions(): array
    {
        return app(PayoutRepositoryContract::class)->settleableStoreOptions();
    }
}
