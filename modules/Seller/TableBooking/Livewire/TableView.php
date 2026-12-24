<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\SetDiningTableActiveAction;
use App\Actions\TableBooking\SetTableWalkInAction;
use App\Exceptions\TableBookingRefusedException;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Support\IstDate;
use App\TableBooking\TableDayReader;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/**
 * Table Bookings → Table view: every table in every slot of today, where a
 * walk-in is ticked, and every table drawn as it is now with its open/closed
 * switch. Each call finds the table among the open store's own; one that is
 * not there, or a slot taken meanwhile, is answered with a message and the
 * grid as it now stands.
 */
#[Layout('cuba.layouts.master')]
final class TableView extends Component
{
    use Concerns\OpensFoodStore;
    use StaysOnItsStore;

    /** @param  string  $slot  TableDaySlot::key() */
    public function walkIn(int $tableId, string $slot, bool $seated, SetTableWalkInAction $set): void
    {
        $focus = "slot-{$tableId}-{$slot}";

        try {
            $set->handle($this->storeId(), $tableId, $slot, $seated);
        } catch (TableBookingRefusedException $e) {
            $this->say($e->getMessage(), $focus, failed: true);

            return;
        }

        $table = $this->tables()->findForSeller($tableId, $this->storeId())?->name;
        $time = IstDate::time(CarbonImmutable::parse($slot, IstDate::TIMEZONE));
        $this->say("{$table}, {$time}: ".($seated ? 'walk-in.' : 'free again.'), $focus);
    }

    public function switchTable(int $tableId, bool $open, SetDiningTableActiveAction $set): void
    {
        $table = $this->tables()->findForSeller($tableId, $this->storeId());

        if ($table === null) {
            $this->say('That table no longer exists.', failed: true);

            return;
        }

        $set->handle($table, $open);
        $this->say($open
            ? "{$table->name} is open: customers can book it."
            : "{$table->name} is closed: it takes no new bookings. Bookings it already has stay.", "switch-{$tableId}");
    }

    public function render(TableDayReader $reader): View
    {
        return view('seller-tablebooking::view', ['day' => $reader->today($this->storeId())])->layoutData([
            'pageTitle' => 'Table view',
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'seller.table-booking.index'], ['label' => 'Table view']],
        ]);
    }

    /** One line at the foot of the screen, so the grid does not move under the finger. $focus: the box that was pressed. */
    private function say(string $text, string $focus = '', bool $failed = false): void
    {
        $this->dispatch('table-view-said', text: $text, focus: $focus, failed: $failed);
    }

    private function tables(): DiningTableRepositoryContract
    {
        return app(DiningTableRepositoryContract::class);
    }
}
