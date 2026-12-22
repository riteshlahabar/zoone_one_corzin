<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire\Concerns;

use App\Exceptions\TableBookingRefusedException;
use App\Support\IstDate;
use App\TableBooking\TableAvailability;
use App\TableBooking\TableBookingSettings;
use App\TableBooking\TableCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * The date box and the free times under it, for a new booking and for a
 * changed one. Only free times are listed; the action checks again on submit.
 */
trait PicksATime
{
    /** Y-m-d from the date input. */
    public string $date = '';

    /** H:i, one of the listed times. */
    public string $time = '';

    public function updatedDate(): void
    {
        $this->time = '';
        $this->resetValidation(['date', 'time']);
    }

    public function pickTime(string $time): void
    {
        $this->time = $time;
        $this->resetValidation('time');
    }

    /** Null until there is a real date to look up. */
    private function availability(int $sellerId, int $guests, ?int $bookingId = null): ?TableAvailability
    {
        $day = $this->day();

        return $day === null || $guests < 1 ? null : app(TableCalendar::class)->on($sellerId, $day, $guests, $bookingId);
    }

    /** @return array<string, list<string>> */
    private function timeRules(): array
    {
        return ['date' => ['bail', 'required', 'date_format:Y-m-d'], 'time' => ['bail', 'required', 'date_format:H:i']];
    }

    /** @return array<string, string> */
    private function timeMessages(): array
    {
        return [
            'date.required' => 'Choose a date.',
            'date.date_format' => 'Choose a valid date from the calendar.',
            'time.required' => 'Choose one of the free times.',
            'time.date_format' => 'Choose one of the listed times.',
        ];
    }

    /** After validation: the chosen moment, IST. */
    private function startsAt(): CarbonImmutable
    {
        return $this->day()?->setTimeFromTimeString($this->time)
            ?? throw new TableBookingRefusedException('Choose a valid date from the calendar.', 'date');
    }

    /** @return array{minDate: string, maxDate: string} */
    private function dateLimits(): array
    {
        return [
            'minDate' => IstDate::today()->format('Y-m-d'),
            'maxDate' => IstDate::today()->addDays(TableBookingSettings::HORIZON_DAYS)->format('Y-m-d'),
        ];
    }

    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     */
    private function validateAndFocus(array $rules, array $messages): void
    {
        try {
            $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($e->errors()));

            throw $e;
        }
    }

    private function showRefusal(TableBookingRefusedException $e): void
    {
        // The list is drawn again without a time that has just been taken.
        if ($e->field === 'time') {
            $this->time = '';
        }

        $this->addError($e->field, $e->getMessage());
        $this->dispatch('crud-focus-invalid', field: $e->field);
    }

    private function day(): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $this->date) === 1 ? IstDate::tryParse($this->date)?->startOfDay() : null;
    }
}
