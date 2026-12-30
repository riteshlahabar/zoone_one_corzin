<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\CreateProviderSlotsAction;
use App\Actions\Booking\Data\SlotBreaks;
use App\Actions\Booking\Data\SlotPlan;
use App\Booking\LongServiceHint;
use App\Booking\SlotBookings;
use App\Booking\SlotResolver;
use App\Booking\TakenDates;
use App\Exceptions\BookingBlockedException;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;

/**
 * Services → Time slots: a month calendar, a form that makes slots from a
 * date range and a time range, and the slots of the clicked date.
 */
#[Layout('cuba.layouts.master')]
final class SlotSchedule extends Component
{
    use Concerns\AddsDaySlot;
    use Concerns\DeletesServiceSlots;
    use Concerns\ManagesDaySlots;
    use Concerns\PicksSlotDates;
    use Concerns\TakesWalkIns;
    use StaysOnItsStore;

    /** @var array<string, mixed> the create form; read through SlotPlan */
    public array $form = [];

    public function mount(): void
    {
        $today = IstDate::today();
        $this->month = $today->format('Y-m');
        $this->selected = $today->format('Y-m-d');
        // A date with slots is not offered for new ones.
        $from = $this->hasSlots($today) ? '' : $this->selected;
        $this->form = [
            'from' => $from, 'to' => $from, 'weekly' => false, 'days' => [$today->isoWeekday()],
            'from_time' => '09:00', 'to_time' => '17:00', 'breaks' => [], 'interval' => 60, 'capacity' => 1,
        ];
    }

    public function updatedForm(mixed $value, string $key): void
    {
        // Break messages compare rows with each other and with the working time.
        str_starts_with($key, 'breaks') || in_array($key, ['from_time', 'to_time'], true)
            ? $this->resetValidation()
            : $this->resetValidation('form.'.$key);

        // A start moved past the end takes the end with it: one day stays one day.
        if ($key === 'from') {
            $from = IstDate::tryParse($value);
            $to = IstDate::tryParse($this->form['to'] ?? null);

            if ($from !== null && $to !== null && $to->lessThan($from)) {
                $this->form['to'] = $value;
            }
        }

        // A repeat without an end is the usual case; one day is no period.
        if ($key === 'weekly' && $this->isWeekly() && ($this->form['to'] ?? '') === ($this->form['from'] ?? '')) {
            $this->form['to'] = '';
        }

        // Emptying the end of a repeat keeps the days chosen for it.
        if ($key === 'from' || ($key === 'to' && $value !== '' && $value !== null)) {
            $this->syncDays();
        }
    }

    public function addBreak(): void
    {
        $breaks = $this->breaks();

        if (count($breaks) < SlotBreaks::MAX) {
            $this->form['breaks'] = [...$breaks, ['from' => '', 'to' => '']];
        }
    }

    public function removeBreak(int $index): void
    {
        $breaks = $this->breaks();
        unset($breaks[$index]);
        $this->form['breaks'] = array_values($breaks);
        $this->resetValidation();
    }

    public function create(CreateProviderSlotsAction $create): void
    {
        $this->resetValidation();
        $errors = SlotPlan::errors($this->form);

        if ($errors === []) {
            try {
                $result = $create->handle($this->sellerId(), SlotPlan::from($this->form));
            } catch (BookingBlockedException $e) {
                $errors = [$e->field => $e->getMessage()];
            }
        }

        if ($errors !== []) {
            foreach ($errors as $field => $message) {
                $this->addError('form.'.$field, $message);
            }

            $this->dispatch('crud-focus-invalid', field: 'form.'.array_key_first($errors));

            return;
        }

        $this->selected = $result->first->format('Y-m-d');
        $this->month = substr($this->selected, 0, 7);
        $this->closeTask();
        $this->stopAdding();
        $this->clearTicks();

        if ($result->created > 0) {
            // These dates now have slots; the times stay for the next dates.
            $this->form['from'] = $this->form['to'] = '';
        }

        session()->now($result->created > 0 ? 'success' : 'warning', $result->message());
    }

    public function render(SlotResolver $resolver, SlotBookings $bookings, TakenDates $takenDates, ServiceRepositoryContract $services): View
    {
        $sellerId = $this->sellerId();
        $month = $this->monthStart();
        $monthEnd = $month->endOfMonth()->startOfDay();
        $day = $this->selectedDay();
        $date = $day->format('Y-m-d');
        $days = $resolver->between($sellerId, $month, $monthEnd);
        $daySlots = $days[$date] ?? $resolver->on($sellerId, $day);
        $booked = $bookings->between($sellerId, $month, $monthEnd);
        $dayBooked = isset($days[$date]) ? $booked : $bookings->between($sellerId, $day, $day);
        $onSlots = $daySlots->mapWithKeys(fn ($slot): array => [$slot->id => SlotBookings::onSlot($dayBooked, $slot, $date)]);
        $this->keepTicksOf($daySlots);
        $plan = $this->plan($this->form);
        // Half-typed breaks do not change which dates are taken.
        $datePlan = $plan ?? $this->plan([...$this->form, 'breaks' => []]);
        $taken = $datePlan === null ? [] : $takenDates->of($sellerId, $datePlan);

        return view('seller-booking::slots', [
            'monthStart' => $month,
            'canGoBack' => $this->isMonthShown($month->subMonth()),
            'canGoOn' => $this->isMonthShown($month->addMonth()),
            'cells' => $this->cells($month, $days, $booked),
            'day' => $day,
            'daySlots' => $daySlots,
            'longServiceHint' => LongServiceHint::for($services->longestPackage($sellerId), $daySlots),
            'onSlots' => $onSlots,
            'walkIns' => $this->walkInSlots($day, $daySlots, $dayBooked),
            'offSlots' => $dayBooked->filter(fn ($b): bool => IstDate::forInput($b->starts_at) === $date)
                ->whereNotIn('id', $onSlots->flatten(1)->pluck('id'))->values(),
            'breaks' => $this->breaks(),
            'plan' => $plan,
            'taken' => $taken,
            'freeDates' => $datePlan === null ? [] : TakenDates::free($datePlan, $taken),
            'target' => $this->slotId === null ? null : $daySlots->firstWhere('id', $this->slotId),
            'tickedSlots' => $daySlots->whereIn('id', $this->tickedIds()),
            'lastDate' => IstDate::forInput(IstDate::today()->addDays(SlotPlan::MAX_AHEAD_DAYS)),
        ])->layoutData([
            'pageTitle' => 'Time slots',
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => 'Time slots']],
        ]);
    }

    /** @param array<string, mixed> $form */
    private function plan(array $form): ?SlotPlan
    {
        try {
            return SlotPlan::from($form);
        } catch (BookingBlockedException) {
            return null;
        }
    }

    /** @return list<mixed> */
    private function breaks(): array
    {
        return is_array($this->form['breaks'] ?? null) ? array_values($this->form['breaks']) : [];
    }

    private function isWeekly(): bool
    {
        return (bool) ($this->form['weekly'] ?? false);
    }

    private function sellerId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
