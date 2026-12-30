<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire\Concerns;

use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The month calendar of the table slot screen, as on the service Time slots
 * screen: one click shows a date and starts the form's range on it; a later
 * second click ends the range.
 */
trait BrowsesSlotCalendar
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

    public function pickDate(string $date): void
    {
        $day = IstDate::tryParse($date);

        if ($day === null || $day < IstDate::today() || ! $this->isMonthShown($day->startOfMonth())) {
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
            $this->form['to'] = ($this->form['weekly'] ?? false) ? '' : $date;
        }

        $this->selected = $date;
        $this->closeTask();
        $this->clearTicks();
        $this->syncDays();
    }

    /**
     * @param  array<string, Collection>  $days  slots by Y-m-d
     * @param  list<string>  $closed  Y-m-d
     * @param  array<string, int>  $booked  bookings by Y-m-d
     * @return list<?array{date: string, day: int, past: bool, open: int, off: int, closed: bool, booked: int, in_range: bool}> null pads the first week
     */
    private function cells(CarbonImmutable $month, array $days, array $closed, array $booked): array
    {
        $cells = array_fill(0, $month->isoWeekday() - 1, null);
        $today = IstDate::today()->format('Y-m-d');
        $from = IstDate::tryParse($this->form['from'] ?? '')?->format('Y-m-d');
        $to = IstDate::tryParse($this->form['to'] ?? '')?->format('Y-m-d') ?? $from;

        foreach ($days as $date => $slots) {
            $open = $slots->where('is_active', true)->count();
            $cells[] = [
                'date' => $date,
                'day' => (int) substr($date, 8),
                'past' => $date < $today,
                'open' => $open,
                'off' => $slots->count() - $open,
                'closed' => in_array($date, $closed, true),
                'booked' => $booked[$date] ?? 0,
                'in_range' => $from !== null && $date >= $from && $date <= $to,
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

    private function monthStart(): CarbonImmutable
    {
        $month = IstDate::tryParse($this->month.'-01');

        return $month !== null && $this->isMonthShown($month) ? $month : IstDate::today()->startOfMonth();
    }

    private function isMonthShown(CarbonImmutable $month): bool
    {
        $today = IstDate::today();

        return $month >= $today->startOfMonth() && $month <= $today->addDays(TableSlotPlan::MAX_AHEAD_DAYS);
    }

    private function selectedDay(): CarbonImmutable
    {
        $day = IstDate::tryParse($this->selected);

        return $day !== null && $day >= IstDate::today() && $this->isMonthShown($day) ? $day->startOfDay() : IstDate::today();
    }
}
