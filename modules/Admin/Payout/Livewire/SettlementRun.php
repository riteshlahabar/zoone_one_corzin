<?php

declare(strict_types=1);

namespace Modules\Admin\Payout\Livewire;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementDraft;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Actions\Payout\UnsettledSales;
use App\Exceptions\PayoutBlockedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Booking;
use App\Models\Order;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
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
 * the lines are the orders' own snapshots, and the amount to pay is never more
 * than the store's wallet still has (SettlementDraft).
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
            ->subtitle('Turns one store’s unsettled online sales (delivered orders and completed bookings) in a finished period into one settlement. Nothing is sent to a bank here — the transfer is confirmed on the statement afterwards.')
            ->section('What to settle', [
                Field::select('seller_id', 'Store', $this->storeOptions())
                    ->required()->width(4)
                    ->placeholder($this->storeOptions() === [] ? 'Nothing to settle' : 'Choose a store')
                    ->hint('Only stores with a delivered order or completed booking, paid online, that no settlement has claimed.'),
                Field::date('period_from', 'Period from')->required()->width(4)
                    ->hint('Indian calendar days, inclusive at both ends.'),
                Field::date('period_to', 'Period to')->required()->width(4)
                    ->hint('Must already be in the past — a period still running would settle orders still arriving in it.'),
            ])
            ->section('What this will cover', [
                Field::view('preview', 'Orders and bookings in this period', 'admin::payout.run-preview'),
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
            "Settlement #{$payout->id} is built: ".$payout->contentsLabel()
            .", {$payout->net()->format()} to pay to {$seller->store_name}. Confirm the transfer on its statement.",
        );

        return route('admin.payout.show', ['id' => $payout->id]);
    }

    /**
     * Which field a refusal belongs on. Nothing to settle, or nothing left in
     * the wallet, is about the store. "Already built" is about the
     * store-and-period pair; the period is what an operator changes first.
     */
    private function fieldFor(PayoutBlockedException $e): string
    {
        return Str::contains($e->getMessage(), ['no unsettled delivered orders', 'no money left in its wallet'])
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
     * What this run would build, read by the preview partial from the same
     * draft BuildSettlementAction writes. Empty until a store is chosen, and
     * empty again if the dates do not make a period.
     */
    public function draft(): SettlementDraft
    {
        $sellerId = (int) ($this->form['seller_id'] ?? 0);
        $nothing = new SettlementDraft(collect(), Money::zero());

        if ($sellerId === 0) {
            return $nothing;
        }

        try {
            return app(UnsettledSales::class)->draft($sellerId, $this->period());
        } catch (PayoutBlockedException) {
            return $nothing;
        }
    }

    /** @return Collection<int, Order|Booking> The orders and bookings this run would cover. */
    public function preview(): Collection
    {
        return $this->draft()->sales;
    }

    /** What the run would pay — the figure BuildSettlementAction writes. */
    public function previewNet(): Money
    {
        return $this->draft()->payable();
    }

    /** @return array<int, string> */
    private function storeOptions(): array
    {
        return app(PayoutRepositoryContract::class)->settleableStoreOptions();
    }
}
