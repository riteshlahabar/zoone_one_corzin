<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\Data\SlotPlan;
use App\Booking\SlotResolver;
use App\Models\Booking;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The month calendar of the slot screen: which month and date are shown, and
 * clicking dates into the create form. A date that has slots is only opened;
 * it never becomes the start or end of a new range.
 */
trait PicksSlotDates
{
    /** Y-m, the month on screen. */
    public string $month = '';

    /** Y-m-d, the date whose slots are listed. */
    public string $selected = '';

    public function shiftMonth(int $by): void
    {
        $next = $this->monthStart()->addMonths($by > 0 ? 1 : -1);

        if ($this->isMonthShown($next)) {
            $this->month = $next->format('Y-m');
        }
    }

    /** One click lists a date and starts a range on it; a later second click ends the range. */
    public function pickDate(string $date): void
    {
        $day = $this->show($date);

        if ($day === null || $this->hasSlots($day)) {
            return;
        }

        $date = $day->format('Y-m-d');
        $from = $this->form['from'] ?? '';
        $to = $this->form['to'] ?? '';
        $oneDay = $from !== '' && ($to === '' || $to === $from);

        if ($oneDay && $date > $from) {
            $this->form['to'] = $date;
        } else {
            $this->form['from'] = $date;
            $this->form['to'] = $this->isWeekly() ? '' : $date;
        }

        $this->resetValidation();
        $this->syncDays();
    }

    /** "Edit" beside a date that already has slots: opens its list. */
    public function openDate(string $date): void
    {
        $day = $this->show($date);

        if ($day !== null) {
            $this->month = $day->format('Y-m');
            $this->dispatch('slot-day-opened');
        }
    }

    private function show(string $date): ?CarbonImmutable
    {
        $day = IstDate::tryParse($date)?->startOfDay();

        if ($day === null || $day < IstDate::today() || ! $this->isMonthShown($day)) {
            return null;
        }

        $this->selected = $day->format('Y-m-d');
        $this->closeTask();
        $this->stopAdding();
        $this->clearTicks();

        return $day;
    }

    /**
     * @param  array<string, Collection>  $days
     * @param  Collection<int, Booking>  $bookings
     * @return list<?array{date: string, day: int, past: bool, open: int, off: int, booked: int, in_range: bool}> null pads the first week
     */
    private function cells(CarbonImmutable $month, array $days, Collection $bookings): array
    {
        $cells = array_fill(0, $month->isoWeekday() - 1, null);
        $today = IstDate::today()->format('Y-m-d');
        $from = IstDate::tryParse($this->form['from'] ?? '')?->format('Y-m-d');
        $to = IstDate::tryParse($this->form['to'] ?? '')?->format('Y-m-d') ?? $from;
        $booked = $bookings->countBy(fn (Booking $b): string => IstDate::forInput($b->starts_at));

        foreach ($days as $date => $slots) {
            $open = $slots->where('is_active', true)->count();
            $cells[] = [
                'date' => $date,
                'day' => (int) substr($date, 8),
                'past' => $date < $today,
                'open' => $open,
                'off' => $slots->count() - $open,
                'booked' => (int) $booked->get($date, 0),
                'in_range' => $slots->isEmpty() && $from !== null && $date >= $from && $date <= $to,
            ];
        }

        return $cells;
    }

    /** Ticks the weekdays the chosen dates cover. */
    private function syncDays(): void
    {
        $from = IstDate::tryParse($this->form['from'] ?? '');
        $to = IstDate::tryParse($this->form['to'] ?? '') ?? $from;

        if ($from === null || $to < $from) {
            return;
        }

        $days = [];

        for ($day = $from; $day <= $to && count($days) < 7; $day = $day->addDay()) {
            $days[] = $day->isoWeekday();
        }

        sort($days);
        $this->form['days'] = $days;
    }

    private function hasSlots(CarbonImmutable $day): bool
    {
        return app(SlotResolver::class)->on($this->sellerId(), $day)->isNotEmpty();
    }

    private function monthStart(): CarbonImmutable
    {
        $month = IstDate::tryParse($this->month.'-01');

        return $month !== null && $this->isMonthShown($month) ? $month : IstDate::today()->startOfMonth();
    }

    private function isMonthShown(CarbonImmutable $month): bool
    {
        $today = IstDate::today();

        return $month >= $today->startOfMonth() && $month <= $today->addDays(SlotPlan::MAX_AHEAD_DAYS);
    }

    private function selectedDay(): CarbonImmutable
    {
        $day = IstDate::tryParse($this->selected);

        return $day !== null && $day >= IstDate::today() && $this->isMonthShown($day) ? $day->startOfDay() : IstDate::today();
    }
}
