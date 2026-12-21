<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\SaveTableBookingSetupAction;
use App\Exceptions\TableBookingRefusedException;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Support\IstDate;
use App\Support\TradingHours;
use App\TableBooking\SessionTimes;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableBookingSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Table Bookings → Timings & settings: the switch, how bookings are confirmed,
 * how long a table is held, the week's sessions and the closed dates. No {id}:
 * the store is always the open one.
 */
#[Layout('cuba.layouts.master')]
final class TableBookingSetup extends Component
{
    use Concerns\ManagesClosedDates;
    use Concerns\OpensFoodStore;

    private const MAX_PER_DAY = 4;

    public bool $enabled = false;

    /** "accept" each one, or "auto". */
    public string $confirmation = 'accept';

    public string $holdMinutes = '';

    /** @var array<int, list<array{opens: string, closes: string}>> by ISO weekday */
    public array $sessions = [];

    public function mount(TableBookingSetupRepositoryContract $setup): void
    {
        $settings = $setup->settings($this->storeId());
        $this->enabled = $settings->enabled;
        $this->confirmation = $settings->autoConfirm ? 'auto' : 'accept';
        $this->holdMinutes = (string) $settings->holdMinutes;
        $saved = $setup->sessions($this->storeId())->groupBy('weekday');

        foreach (array_keys(TradingHours::DAY_NAMES) as $weekday) {
            $this->sessions[$weekday] = [];

            foreach ($saved->get($weekday, []) as $session) {
                $this->sessions[$weekday][] = ['opens' => substr((string) $session->opens_at, 0, 5), 'closes' => substr((string) $session->closes_at, 0, 5)];
            }
        }
    }

    public function addSession(int $weekday): void
    {
        $this->sessions = $this->week();

        if (isset($this->sessions[$weekday]) && count($this->sessions[$weekday]) < self::MAX_PER_DAY) {
            $this->sessions[$weekday][] = ['opens' => '', 'closes' => ''];
        }

        $this->resetValidation();
    }

    public function removeSession(int $weekday, int $index): void
    {
        $this->sessions = $this->week();
        unset($this->sessions[$weekday][$index]);
        $this->sessions = $this->week();
        $this->resetValidation();
    }

    /** Gives every day the timings of this one. */
    public function copyToAllDays(int $weekday): void
    {
        $week = $this->week();
        $this->sessions = array_map(fn (): array => $week[$weekday] ?? [], $week);
        $this->resetValidation();
    }

    public function save(SaveTableBookingSetupAction $save, TableBookingDoor $door): void
    {
        $this->sessions = $this->week();
        $this->validateAndFocus([
            'enabled' => ['boolean'],
            'confirmation' => ['required', Rule::in(['accept', 'auto'])],
            'holdMinutes' => ['required', Rule::in(TableBookingSettings::HOLD_OPTIONS)],
        ], [
            'confirmation.*' => 'Choose how bookings are confirmed.',
            'holdMinutes.*' => 'Choose how long a table is held.',
        ], fn (): array => SessionTimes::problems($this->sessions, (int) $this->holdMinutes));

        $storeId = $this->storeId();

        try {
            $save->handle($storeId, new TableBookingSettings($this->enabled, $this->confirmation === 'auto', (int) $this->holdMinutes), $this->sessions);
        } catch (TableBookingRefusedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return;
        }

        session()->now('success', $this->enabled && $door->missing($storeId) === []
            ? 'Saved. Customers can book a table on your store page.'
            : 'Saved. Bookings already made are not changed.');
    }

    public function render(TableBookingSetupRepositoryContract $setup, TableBookingDoor $door): View
    {
        $storeId = $this->storeId();
        $this->sessions = $this->week();

        return view('seller-tablebooking::setup', [
            'missing' => $door->missing($storeId),
            'live' => $setup->settings($storeId)->enabled,
            'days' => TradingHours::DAY_NAMES,
            'maxPerDay' => self::MAX_PER_DAY,
            'holdOptions' => TableBookingSettings::holdOptions(),
            'closures' => $setup->upcomingClosures($storeId),
            'today' => IstDate::today()->format('Y-m-d'),
        ])->layoutData([
            'pageTitle' => 'Timings & settings',
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'seller.table-booking.index'], ['label' => 'Timings & settings']],
        ]);
    }

    /** "First table 07:00 PM, last table 09:30 PM", or '' until both times make sense. */
    public function sessionHint(int $weekday, int $index): string
    {
        $session = $this->week()[$weekday][$index] ?? ['opens' => '', 'closes' => ''];
        $hold = (int) $this->holdMinutes;

        if (SessionTimes::problems([$weekday => [$session]], $hold) !== [] || ! in_array($hold, TableBookingSettings::HOLD_OPTIONS, true)) {
            return '';
        }

        $starts = SessionTimes::starts(IstDate::today(), $session['opens'], $session['closes'], $hold);

        return 'First table '.IstDate::time($starts[0]).', last table '.IstDate::time(end($starts));
    }

    /**
     * The week as the browser sent it, cut to its own shape: seven days, a few
     * sessions each, two strings per session.
     *
     * @return array<int, list<array{opens: string, closes: string}>>
     */
    private function week(): array
    {
        $week = [];

        foreach (array_keys(TradingHours::DAY_NAMES) as $weekday) {
            $rows = $this->sessions[$weekday] ?? [];
            $week[$weekday] = [];

            foreach (array_slice(is_array($rows) ? array_values($rows) : [], 0, self::MAX_PER_DAY) as $row) {
                $time = fn (string $key): string => is_array($row) && is_string($row[$key] ?? null) ? substr($row[$key], 0, 5) : '';
                $week[$weekday][] = ['opens' => $time('opens'), 'closes' => $time('closes')];
            }
        }

        return $week;
    }

    /**
     * Shows every message at its field and moves to the first one.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @param  ?callable(): array<string, string>  $more  problems no rule can say, by field
     */
    private function validateAndFocus(array $rules, array $messages, ?callable $more = null): void
    {
        $this->resetValidation();
        $validator = validator($this->only(array_keys($rules)), $rules, $messages);
        $validator->after(function ($validator) use ($more): void {
            foreach ($more === null ? [] : $more() as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($validator->errors()->messages()));

            throw new ValidationException($validator);
        }
    }
}
