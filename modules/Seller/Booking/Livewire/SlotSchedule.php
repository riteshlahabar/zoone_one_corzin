<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\SaveProviderSlotsAction;
use App\Exceptions\BookingBlockedException;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;

/**
 * The provider's weekly slot template: on which days, at which start times,
 * and how many jobs at once. Customers can only pick these times.
 */
#[Layout('cuba.layouts.master')]
final class SlotSchedule extends Component
{
    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** @var list<array{weekday: int|string, time: string, capacity: int|string}> */
    public array $rows = [];

    public function mount(ProviderSlotRepositoryContract $slots): void
    {
        foreach ($slots->forSeller($this->sellerId()) as $slot) {
            $this->rows[] = ['weekday' => (int) $slot->weekday, 'time' => $slot->startLabel(), 'capacity' => (int) $slot->capacity];
        }
    }

    public function addRow(): void
    {
        $last = end($this->rows) ?: ['weekday' => 1, 'time' => '09:00', 'capacity' => 1];
        $this->rows[] = ['weekday' => $last['weekday'], 'time' => '', 'capacity' => $last['capacity']];
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    /** Copies Monday's times onto every other day, replacing theirs. */
    public function copyMondayToAll(): void
    {
        $monday = array_values(array_filter($this->rows, fn (array $r): bool => (int) $r['weekday'] === 1));
        $rows = $monday;

        foreach (range(2, 7) as $day) {
            foreach ($monday as $row) {
                $rows[] = [...$row, 'weekday' => $day];
            }
        }

        $this->rows = $rows;
    }

    public function save(SaveProviderSlotsAction $save): void
    {
        $this->resetValidation();

        try {
            $count = $save->handle($this->sellerId(), $this->rows);
        } catch (BookingBlockedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return;
        }

        session()->now('success', "Saved {$count} weekly ".($count === 1 ? 'slot' : 'slots').'.');
    }

    public function render(): View
    {
        return view('seller-booking::slots')->layoutData([
            'pageTitle' => 'Booking slots',
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => 'Slots']],
        ]);
    }

    private function sellerId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
