<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\ProposeBookingChangeAction;
use App\Booking\BookingPaymentPosition;
use App\Booking\DayTimes;
use App\Booking\SlotCalendar;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * "Propose a change" on the seller detail screen: another time, a revised
 * price or a quotation for the customer to accept (decision #56). The time is
 * one of the free slots customers see; ProposeBookingChangeAction checks it
 * again under the provider's lock.
 */
trait ProposesChange
{
    public string $proposedDate = '';

    public string $proposedTime = '';

    public string $proposedPrice = '';

    public string $proposalNote = '';

    public function updatedProposedDate(): void
    {
        $this->proposedTime = '';
        $this->resetValidation(['proposedDate', 'proposedTime']);
    }

    public function propose(ProposeBookingChangeAction $propose): void
    {
        $booking = $this->booking();
        $this->validateProposal($booking);

        try {
            $propose->handle(
                $booking,
                $this->proposedDate === '' ? null : CarbonImmutable::createFromFormat('Y-m-d H:i', $this->proposedDate.' '.$this->proposedTime, IstDate::TIMEZONE),
                $this->proposedPrice === '' ? null : Money::fromRupees($this->proposedPrice),
                $this->proposalNote,
            );
        } catch (BookingBlockedException $e) {
            $field = match (true) {
                $e->field === 'proposed_price' => 'proposedPrice',
                $this->proposedDate === '' => 'proposedDate',
                default => 'proposedTime',
            };
            $this->addError($field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $field);

            return;
        }

        $this->reset('proposedDate', 'proposedTime', 'proposedPrice', 'proposalNote');
        session()->flash('success', 'Sent to the customer. The booking is confirmed once they accept.');
        $this->redirectRoute('seller.booking.show', ['id' => $this->bookingId], navigate: true);
    }

    /** @return array{timeSlots: list<array{time: string, label: string, period: string, starts_at: CarbonImmutable}>, breakNotices: list<string>, noFreeTime: string} free, and not the time it has now */
    private function proposableSlots(Booking $booking): array
    {
        $day = IstDate::tryParse($this->proposedDate);
        $minutes = (int) $booking->duration_max_minutes;
        $times = $day === null
            ? new DayTimes([], $minutes)
            : app(SlotCalendar::class)->timesOn((int) $booking->seller_id, $day, $minutes, (int) $booking->id);

        return [
            'timeSlots' => array_values(array_filter(
                $times->free,
                fn (array $slot): bool => ! $slot['starts_at']->equalTo($booking->starts_at),
            )),
            'breakNotices' => $times->notices(),
            'noFreeTime' => DayTimes::NONE_FREE,
        ];
    }

    private function validateProposal(Booking $booking): void
    {
        $priceIsFixed = BookingPaymentPosition::of($booking)->priceIsFixed();
        $needsPrice = ! $priceIsFixed && (bool) $booking->service?->isQuotationOnly();

        try {
            $this->validate([
                'proposedDate' => [Rule::requiredIf($priceIsFixed && $this->proposedPrice === ''), 'nullable', 'date_format:Y-m-d'],
                'proposedTime' => [Rule::requiredIf($this->proposedDate !== ''), 'nullable', 'date_format:H:i'],
                'proposedPrice' => [Rule::requiredIf($needsPrice), 'nullable', 'numeric', 'min:1', 'max:42949672'],
                'proposalNote' => ['nullable', 'string', 'max:500'],
            ], [
                'proposedDate.required' => 'Choose a new date.',
                'proposedDate.date_format' => 'Choose a valid date.',
                'proposedTime.required' => 'Choose one of the free times of this day.',
                'proposedTime.date_format' => 'Choose one of the listed times.',
                'proposedPrice.required' => 'Enter the quoted price for this service.',
                'proposedPrice.numeric' => 'The price must be a number, such as 1499.',
                'proposedPrice.min' => 'Enter a price of at least ₹1.',
                'proposedPrice.max' => 'This price is too high.',
                'proposalNote.max' => 'Keep the note under 500 characters.',
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($e->errors()));

            throw $e;
        }
    }
}
