<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\CreateProviderSlotsAction;
use App\Actions\Booking\Data\SlotPlan;
use App\Booking\SlotResolver;
use App\Exceptions\BookingBlockedException;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;

/**
 * Services → Time slots: a month calendar, a form that makes slots from a
 * date range and a time range, and the slots of the clicked date.
 */
#[Layout('cuba.layouts.master')]
final class SlotSchedule extends Component
{
    use Concerns\ManagesDaySlots;

    /** Y-m, the month on screen. */
    public string $month = '';

    /** Y-m-d, the date whose slots are listed. */
    public string $selected = '';

    /** @var array<string, mixed> the create form; read through SlotPlan */
    public array $form = [];

    public function mount(): void
    {
        $today = IstDate::today();
        $this->month = $today->format('Y-m');
        $this->selected = $today->format('Y-m-d');
        $this->form = [
            'from' => $this->selected, 'to' => $this->selected, 'weekly' => false, 'days' => [$today->isoWeekday()],
            'from_time' => '09:00', 'to_time' => '17:00', 'interval' => 60, 'capacity' => 1,
        ];
    }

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
            $this->form['to'] = $this->isWeekly() ? '' : $date;
        }

        $this->selected = $date;
        $this->closeTask();
        $this->syncDays();
    }

    public function updatedForm(mixed $value, string $key): void
    {
        $this->resetValidation('form.'.$key);

        // A repeat without an end is the usual case; one day is no period.
        if ($key === 'weekly' && $this->isWeekly() && ($this->form['to'] ?? '') === ($this->form['from'] ?? '')) {
            $this->form['to'] = '';
        }

        // Emptying the end of a repeat keeps the days chosen for it.
        if ($key === 'from' || ($key === 'to' && $value !== '' && $value !== null)) {
            $this->syncDays();
        }
    }

    public function create(CreateProviderSlotsAction $create): void
    {
        $this->resetValidation();
        $errors = SlotPlan::errors($this->form);

        if ($errors !== []) {
            foreach ($errors as $field => $message) {
                $this->addError('form.'.$field, $message);
            }

            $this->dispatch('crud-focus-invalid', field: 'form.'.array_key_first($errors));

            return;
        }

        $plan = SlotPlan::from($this->form);
        $result = $create->handle($this->sellerId(), $plan);
        $this->selected = ($plan->dates()[0] ?? $plan->from)->format('Y-m-d');
        $this->month = substr($this->selected, 0, 7);
        session()->now($result->created > 0 ? 'success' : 'warning', $result->message());
    }

    public function render(SlotResolver $resolver): View
    {
        $month = $this->monthStart();
        $day = $this->selectedDay();
        $days = $resolver->between($this->sellerId(), $month, $month->endOfMonth()->startOfDay());
        $daySlots = $days[$day->format('Y-m-d')] ?? $resolver->on($this->sellerId(), $day);

        return view('seller-booking::slots', [
            'monthStart' => $month,
            'canGoBack' => $this->isMonthShown($month->subMonth()),
            'canGoOn' => $this->isMonthShown($month->addMonth()),
            'cells' => $this->cells($month, $days),
            'day' => $day,
            'daySlots' => $daySlots,
            'plan' => $this->preview(),
            'target' => $this->slotId === null ? null : $daySlots->firstWhere('id', $this->slotId),
        ])->layoutData([
            'pageTitle' => 'Time slots',
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => 'Time slots']],
        ]);
    }

    /**
     * @param  array<string, Collection>  $days
     * @return list<?array{date: string, day: int, past: bool, open: int, off: int, in_range: bool}> null pads the first week
     */
    private function cells(CarbonImmutable $month, array $days): array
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
                'in_range' => $from !== null && $date >= $from && $date <= $to,
            ];
        }

        return $cells;
    }

    private function preview(): ?SlotPlan
    {
        try {
            return SlotPlan::from($this->form);
        } catch (BookingBlockedException) {
            return null;
        }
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

    private function isWeekly(): bool
    {
        return (bool) ($this->form['weekly'] ?? false);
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

    private function sellerId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
