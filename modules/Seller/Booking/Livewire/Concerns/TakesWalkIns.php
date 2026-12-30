<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\SetServiceWalkInAction;
use App\Booking\WalkInReader;
use App\Booking\WalkInSlot;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * "Walk-in" and "Undo" on each slot of today. The action looks the id up among
 * the open store's slots of today, whatever the browser sends.
 */
trait TakesWalkIns
{
    public function walkIn(int $slotId, bool $came, SetServiceWalkInAction $set): void
    {
        try {
            $slot = $set->handle($this->sellerId(), $slotId, $came);
        } catch (BookingBlockedException $e) {
            session()->now('error', $e->getMessage());

            return;
        }

        session()->now('success', $came ? "Walk-in added at {$slot->label()}." : "One walk-in at {$slot->label()} taken back.");
    }

    /**
     * @param  Collection<int, ProviderSlot>  $slots
     * @param  Collection<int, Booking>  $bookings
     * @return Collection<int, WalkInSlot> by slot id; none on any other day than today
     */
    private function walkInSlots(CarbonImmutable $day, Collection $slots, Collection $bookings): Collection
    {
        return $day->isSameDay(IstDate::today())
            ? app(WalkInReader::class)->read($this->sellerId(), $day, $slots, $bookings)
            : collect();
    }
}
