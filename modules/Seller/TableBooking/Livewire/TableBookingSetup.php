<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\CreateTableSlotsAction;
use App\Actions\TableBooking\Data\TableSlotBreaks;
use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Actions\TableBooking\SaveTableBookingSetupAction;
use App\Exceptions\TableBookingRefusedException;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Support\IstDate;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableSlotBookings;
use App\TableBooking\TableSlotOptions;
use App\TableBooking\TableSlotResolver;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Table Bookings → Timings & settings: the switch, a month calendar of time
 * slots like the service Time slots screen, the form that makes slots, the
 * clicked date's slots and the closed dates. No {id}: the store is always
 * the open one.
 */
#[Layout('cuba.layouts.master')]
final class TableBookingSetup extends Component
{
    use Concerns\BrowsesSlotCalendar;
    use Concerns\DeletesTableSlots;
    use Concerns\ManagesClosedDates;
    use Concerns\ManagesTableSlots;
    use Concerns\OpensFoodStore;
    use Concerns\ValidatesAndFocuses;

    public bool $enabled = false;

    /** @var array<string, mixed> the create form; read through TableSlotPlan */
    public array $form = [];

    public function mount(TableBookingSetupRepositoryContract $setup, DiningTableRepositoryContract $tables): void
    {
        $storeId = $this->storeId();
        $today = IstDate::today();
        $this->enabled = $setup->settings($storeId)->enabled;
        $this->month = $today->format('Y-m');
        $this->selected = $today->format('Y-m-d');
        $this->form = [
            'from' => $this->selected, 'to' => $this->selected, 'weekly' => false, 'days' => [$today->isoWeekday()],
            'from_time' => '12:00', 'to_time' => '15:00', 'breaks' => [], 'length' => 60, 'gap' => '10',
            'tables' => (string) max(1, $tables->activeForSeller($storeId)->count()),
            'options' => array_keys(TableSlotOptions::LABELS),
        ];
    }

    /** The switch saves on its own, as soon as it is flipped. */
    public function updatedEnabled(): void
    {
        app(SaveTableBookingSetupAction::class)->handle($this->storeId(), $this->enabled);
        session()->now('success', match (true) {
            ! $this->enabled => 'Table booking is off. Bookings already made stay.',
            app(TableBookingDoor::class)->missing($this->storeId()) === [] => 'Table booking is on. Customers can book a table on your store page.',
            default => 'Table booking is on. Finish the steps above so customers can see it.',
        });
    }

    public function updatedForm(mixed $value, string $key): void
    {
        $this->resetValidation('form.'.$key);

        // A repeat without an end is the usual case; one day is no period.
        if ($key === 'weekly' && ($this->form['weekly'] ?? false) && ($this->form['to'] ?? '') === ($this->form['from'] ?? '')) {
            $this->form['to'] = '';
        }

        // Emptying the end of a repeat keeps the days chosen for it.
        if ($key === 'from' || ($key === 'to' && $value !== '' && $value !== null)) {
            $this->syncDays();
        }
    }

    public function addBreak(): void
    {
        $breaks = is_array($this->form['breaks'] ?? null) ? array_values($this->form['breaks']) : [];

        if (count($breaks) < TableSlotBreaks::MAX) {
            $breaks[] = ['from' => '', 'to' => ''];
        }

        $this->form['breaks'] = $breaks;
    }

    public function removeBreak(int $index): void
    {
        $breaks = is_array($this->form['breaks'] ?? null) ? $this->form['breaks'] : [];
        unset($breaks[$index]);
        $this->form['breaks'] = array_values($breaks);
        $this->resetValidation();
    }

    public function create(CreateTableSlotsAction $create, DiningTableRepositoryContract $tables): void
    {
        $this->resetValidation();
        $errors = TableSlotPlan::errors($this->form, $tables->activeForSeller($this->storeId())->count());

        if ($errors !== []) {
            foreach ($errors as $field => $message) {
                $this->addError('form.'.$field, $message);
            }

            $this->dispatch('crud-focus-invalid', field: 'form.'.array_key_first($errors));

            return;
        }

        try {
            $result = $create->handle($this->storeId(), $this->form);
        } catch (TableBookingRefusedException $e) {
            $this->showRefusal($e, 'form.');

            return;
        }

        $this->selected = $result->first->format('Y-m-d');
        $this->month = substr($this->selected, 0, 7);
        $this->clearTicks();
        session()->now($result->created > 0 ? 'success' : 'warning', $result->message());
    }

    public function render(TableBookingSetupRepositoryContract $setup, TableBookingDoor $door, TableSlotResolver $resolver, TableSlotBookings $bookings, DiningTableRepositoryContract $tables): View
    {
        $storeId = $this->storeId();
        $month = $this->monthStart();
        $day = $this->selectedDay();
        $days = $resolver->between($storeId, $month, $month->endOfMonth()->startOfDay());
        $daySlots = $days[$day->format('Y-m-d')] ?? $resolver->on($storeId, $day);
        $activeTables = $tables->activeForSeller($storeId)->count();
        $this->keepTicksOf($daySlots);

        return view('seller-tablebooking::setup', [
            'missing' => $door->missing($storeId),
            'monthStart' => $month,
            'canGoBack' => $this->isMonthShown($month->subMonth()),
            'canGoOn' => $this->isMonthShown($month->addMonth()),
            'cells' => $this->cells($month, $days, $setup->closedDatesBetween($storeId, $month, $month->endOfMonth()), $bookings->byDate($storeId)),
            'day' => $day,
            'dayClosed' => $setup->isClosedOn($storeId, $day),
            'daySlots' => $daySlots,
            'dayBooked' => $bookings->byTimeOn($storeId, $day),
            'activeTables' => $activeTables,
            'plan' => $this->preview($activeTables),
            'breaks' => is_array($this->form['breaks'] ?? null) ? array_values($this->form['breaks']) : [],
            'target' => $this->slotId === null ? null : $daySlots->firstWhere('id', $this->slotId),
            'tickedSlots' => $daySlots->whereIn('id', $this->tickedIds()),
            'lastDate' => IstDate::forInput(IstDate::today()->addDays(TableSlotPlan::MAX_AHEAD_DAYS)),
            'closures' => $setup->upcomingClosures($storeId),
            'today' => IstDate::today()->format('Y-m-d'),
        ])->layoutData([
            'pageTitle' => 'Timings & settings',
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'seller.table-booking.index'], ['label' => 'Timings & settings']],
        ]);
    }

    private function preview(int $activeTables): ?TableSlotPlan
    {
        try {
            return TableSlotPlan::from($this->form, $activeTables);
        } catch (TableBookingRefusedException) {
            return null;
        }
    }
}
