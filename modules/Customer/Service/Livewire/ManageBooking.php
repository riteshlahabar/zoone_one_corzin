<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Actions\Booking\CancelBookingAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Booking\BookingChangeGate;
use App\Booking\BookingPaymentPosition;
use App\Booking\SlotCalendar;
use App\Exceptions\BookingBlockedException;
use App\Exceptions\BookingTransitionDeniedException;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * `/bookings/{id}/manage` — ask for a new time, or cancel. Cancelling is
 * free and immediate (an online payment is refunded); a reschedule is a request the
 * provider approves, and the current slot stays booked until then. The
 * provider's cutoffs and limit (BookingChangeGate) hide a closed tab; the
 * Actions enforce them again on submit.
 */
#[Layout('customer::layouts.app')]
final class ManageBooking extends Component
{
    use Concerns\ReportsBookingErrors;
    use Concerns\ResolvesCustomerBooking;

    public const RESCHEDULE_REASONS = ['Personal schedule changed', 'Need a different time slot', 'Provider asked for a change', 'Other'];

    public const CANCEL_REASONS = ['My plans have changed', 'Service no longer needed', 'Found another provider', 'Price or service concern', 'Booked by mistake', 'Other'];

    #[Url(as: 'do', except: 'reschedule')]
    public string $mode = 'reschedule';

    public string $newDate = '';

    public string $newTime = '';

    public string $reason = '';

    public string $notes = '';

    public ?string $done = null;

    public function mount(int $id): void
    {
        $this->bookingId = $id;
        $this->booking();
        $this->mode = $this->mode === 'cancel' ? 'cancel' : 'reschedule';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $reasons = $this->mode === 'cancel' ? self::CANCEL_REASONS : self::RESCHEDULE_REASONS;

        return [
            'newDate' => [Rule::requiredIf($this->mode === 'reschedule'), 'nullable', 'date_format:Y-m-d'],
            'newTime' => [Rule::requiredIf($this->mode === 'reschedule'), 'nullable', 'date_format:H:i'],
            'reason' => ['required', Rule::in($reasons)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'newDate.required' => 'Choose a new date.',
            'newDate.date_format' => 'Choose a valid date from the calendar.',
            'newTime.required' => 'Choose a new time slot.',
            'newTime.date_format' => 'Choose one of the listed times.',
            'reason.required' => $this->mode === 'cancel' ? 'Choose a reason for cancelling.' : 'Choose a reason for rescheduling.',
            'reason.in' => 'Choose one of the listed reasons.',
            'notes.max' => 'Keep the notes under 500 characters.',
        ];
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'cancel' ? 'cancel' : 'reschedule';
        $this->reset('reason', 'done');
        $this->resetValidation();
    }

    public function updatedNewDate(): void
    {
        $this->newTime = '';
    }

    public function submit(CancelBookingAction $cancel, RequestRescheduleAction $reschedule): void
    {
        $this->validateAndFocus();
        $booking = $this->booking();

        try {
            if ($this->mode === 'cancel') {
                $cancelled = $cancel->handle($booking, $this->reason, $this->notes);
                $this->done = 'Your booking is cancelled. '.BookingPaymentPosition::of($cancelled)->afterCancelling();
            } else {
                $at = CarbonImmutable::createFromFormat('Y-m-d H:i', $this->newDate.' '.$this->newTime, IstDate::TIMEZONE);
                $reschedule->handle($booking, $at, $this->reason, $this->notes);
                $this->done = 'Request sent. Your current time stays booked until the provider approves the new one.';
            }
        } catch (BookingBlockedException $e) {
            $this->showBlocked(new BookingBlockedException($e->getMessage(), $e->field === 'slot' ? 'newTime' : $e->field));

            return;
        } catch (BookingTransitionDeniedException) {
            $this->addError('reason', 'This booking can no longer be changed.');

            return;
        }

        $this->reset('newDate', 'newTime', 'reason', 'notes');
        $this->forgetBooking();
    }

    public function render(SlotCalendar $calendar, BookingChangeGate $gate): View
    {
        $booking = $this->booking();
        $change = $gate->forScreen($booking);
        $slots = [];

        // Land on the one tab that is still open, so a closed form never shows.
        if ($this->mode === 'reschedule' && ! $change['canReschedule'] && $change['canCancel']) {
            $this->mode = 'cancel';
        } elseif ($this->mode === 'cancel' && ! $change['canCancel'] && $change['canReschedule']) {
            $this->mode = 'reschedule';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->newDate) === 1) {
            $day = CarbonImmutable::createFromFormat('Y-m-d', $this->newDate, IstDate::TIMEZONE)->startOfDay();
            $slots = array_values(array_filter(
                $calendar->slotsOn((int) $booking->seller_id, $day, (int) $booking->duration_max_minutes, (int) $booking->id),
                fn (array $slot): bool => $slot['available'],
            ));
        }

        return view('customer::service.manage-booking', [
            'booking' => $booking,
            'payment' => BookingPaymentPosition::of($booking),
            'timeSlots' => $slots,
            ...$change,
            'reschedulesUsed' => $gate->reschedulesUsed($booking),
            'reasons' => $this->mode === 'cancel' ? self::CANCEL_REASONS : self::RESCHEDULE_REASONS,
            'minDate' => IstDate::today()->format('Y-m-d'),
            'maxDate' => IstDate::today()->addDays(SlotCalendar::HORIZON_DAYS)->format('Y-m-d'),
        ])->title('Manage booking · '.$booking->reference.' | ZOONE ONE');
    }
}
