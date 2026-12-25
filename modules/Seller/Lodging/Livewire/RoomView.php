<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Actions\Lodging\SetRoomOpenAction;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\LodgingNightReader;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/**
 * Lodging → Room view: every room on the chosen night, with its open/closed
 * switch, and where a walk-in is put in for a number of nights or ended early
 * (TakesWalkIns). Every id goes to the domain with the open store's own id; a
 * refusal is answered with a message and the rooms as they now stand.
 */
#[Layout('cuba.layouts.master')]
final class RoomView extends Component
{
    use Concerns\OpensLodgingStore;
    use Concerns\TakesWalkIns;
    use StaysOnItsStore;

    /** The date box, Y-m-d; also ?date= from a booking. */
    #[Url(except: '')]
    public string $date = '';

    /** The night shown: the last date from today on that was chosen. */
    #[Locked]
    public string $night = '';

    public function mount(): void
    {
        $this->storeId();
        $this->night = $this->date = ($this->readDate() ?? IstDate::today())->format('Y-m-d');
    }

    public function updatedDate(): void
    {
        $this->resetValidation('date');
        $this->closeWalkIn();
        $chosen = $this->readDate();

        if ($chosen === null) {
            $this->addError('date', trim($this->date) === '' ? 'Choose a date.' : 'Choose today or a later date.');
            $this->dispatch('crud-focus-invalid', field: 'date');

            return;
        }

        $this->night = $chosen->format('Y-m-d');
    }

    public function switchRoom(int $roomId, bool $open, SetRoomOpenAction $set): void
    {
        try {
            $title = $set->handle($this->storeId(), $roomId, $open)->title();
        } catch (LodgingRefusedException $e) {
            $this->say($e->getMessage(), failed: true);

            return;
        }

        $this->say($open
            ? "{$title} is open: customers can book it."
            : "{$title} is closed: it takes no new bookings. Bookings it already has stay.", "switch-{$roomId}");
    }

    public function render(LodgingNightReader $reader): View
    {
        $night = $reader->on($this->storeId(), $this->nightShown());

        return view('seller-lodging::view', [
            'night' => $night,
            'today' => IstDate::today(),
            'asked' => $this->roomId === null ? null : $night->room($this->roomId),
        ])->layoutData([
            'pageTitle' => 'Room view',
            'breadcrumbs' => [['label' => 'Lodging bookings', 'route' => 'seller.lodging.index'], ['label' => 'Room view']],
        ]);
    }

    /** Never a night that is over: a page left open past midnight moves on to the new day. */
    private function nightShown(): CarbonImmutable
    {
        $night = IstDate::parseDate($this->night);
        $today = IstDate::today();

        if ($night === null || $night < $today) {
            $this->night = $this->date = $today->format('Y-m-d');

            return $today;
        }

        return $night;
    }

    /** The date in the box when it is one from today on, or null. */
    private function readDate(): ?CarbonImmutable
    {
        $date = IstDate::tryParse($this->date)?->startOfDay();

        return $date === null || $date < IstDate::today() ? null : $date;
    }

    /** One line at the foot of the screen, so the rooms do not move under the finger. $focus: the control that was pressed. */
    private function say(string $text, string $focus = '', bool $failed = false): void
    {
        $this->dispatch('room-view-said', text: $text, focus: $focus, failed: $failed);
    }
}
