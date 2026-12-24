<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TableFoodMenuRepositoryContract;
use App\Support\IstDate;
use App\Support\OrderQuantityLimit;
use App\TableBooking\TableAvailability;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableCalendar;
use App\TableBooking\TableChooser;
use App\TableBooking\TableSlotOptions;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Modules\Customer\TableBooking\Support\KeptTableChoices;

/**
 * After sign-in, checks a guest's held table choices again and hands them to
 * the table form (KeptTableChoices). A time or a table no longer free is left
 * empty, an option (table only, with food) its slot no longer offers becomes the one it
 * does, a dish no longer on the menu is dropped, and the form says why.
 * Nothing is booked or paid here: the customer presses the button on the form, and
 * PlaceTableBookingAction checks everything once more.
 */
final class ContinueHeldTable
{
    public function __construct(
        private readonly Session $session,
        private readonly TableBookingDoor $door,
        private readonly SellerRepositoryContract $sellers,
        private readonly TableCalendar $calendar,
        private readonly TableChooser $chooser,
        private readonly TableFoodMenuRepositoryContract $menu,
        private readonly KeptTableChoices $kept,
    ) {}

    /**
     * The page to open.
     *
     * @param  array{table: int, date: string, time: string, guests: int, dining_table: ?int, dining_table_title: string, food: bool, plates: array<int, int>, names: array<int, string>, expired: bool}  $held
     */
    public function url(array $held): string
    {
        $store = $this->door->openStore($held['table']);

        if ($store === null) {
            return $this->closed($held['table']);
        }

        $form = route('customer.table.book', ['id' => $store->id]);

        if ($held['expired']) {
            return $this->tell("Signing in took a while, so your table choices at {$store->store_name} were not kept. Please choose again.", $form, failed: true);
        }

        [$time, $slotProblem] = $this->heldTime((int) $store->id, $held);
        [$table, $tableProblem] = $this->tableStillFree((int) $store->id, $time, $held);
        [$food, $optionProblem] = $this->optionStillOffered($time, $held['food']);
        [$plates, $dishProblem] = $this->dishesStillOnTheMenu((int) $store->id, $held);
        $dishProblem = $food ? $dishProblem : null;

        $this->kept->keep((int) $store->id, [
            'date' => $held['date'],
            'time' => $slotProblem === null ? $held['time'] : '',
            'guests' => $held['guests'],
            'table' => $table,
            'tableTitle' => $held['dining_table_title'],
            'food' => $food,
            'plates' => $plates,
        ], array_filter([
            // A whole day's reason is shown where the times are listed already.
            'time' => $slotProblem === TableAvailability::TAKEN ? $slotProblem : null,
            'table' => $tableProblem,
            'order' => $optionProblem,
            'dishes' => $dishProblem,
        ]));

        $problems = array_filter([$slotProblem, $tableProblem, $optionProblem, $dishProblem]);

        return $this->tell(implode(' ', [ContinueHeldBooking::KEPT, ...$problems]), $form, failed: $problems !== []);
    }

    /** Hidden, or table booking switched off: a message on a page that still opens. */
    private function closed(int $storeId): string
    {
        $listed = $this->sellers->findPubliclyListed($storeId);

        return $listed === null
            ? $this->tell('That restaurant is no longer available. Please choose another.', route('customer.stores'), failed: true)
            : $this->tell("{$listed->store_name} is not taking table bookings right now.", route('customer.store', ['id' => $listed->id]), failed: true);
    }

    /**
     * The held time as the calendar lists it now, or why it cannot be booked (full, closed or past).
     *
     * @param  array{date: string, time: string, guests: int}  $held
     * @return array{0: ?array{start: CarbonImmutable, taken: list<int>, slot: TableBookingSlot}, 1: ?string}
     */
    private function heldTime(int $storeId, array $held): array
    {
        $day = IstDate::tryParse($held['date'])?->startOfDay();
        $availability = $day === null ? null : $this->calendar->on($storeId, $day, $held['guests']);

        if ($availability?->notice !== null) {
            return [null, $availability->notice];
        }

        $time = $availability?->times[$held['time']] ?? null;

        return [$time, $time === null ? TableAvailability::TAKEN : null];
    }

    /**
     * The chosen table while it is free at the held time, or why it is not.
     * With the time itself gone the choice waits for another time on the form.
     *
     * @param  ?array{taken: list<int>}  $time
     * @param  array{guests: int, dining_table: ?int, dining_table_title: string}  $held
     * @return array{0: ?int, 1: ?string}
     */
    private function tableStillFree(int $storeId, ?array $time, array $held): array
    {
        if ($time === null || $held['dining_table'] === null) {
            return [$held['dining_table'], null];
        }

        try {
            $this->chooser->choose($storeId, $held['dining_table'], $time, $held['guests'], $held['dining_table_title']);
        } catch (TableBookingRefusedException $e) {
            return [null, $e->getMessage()];
        }

        return [$held['dining_table'], null];
    }

    /**
     * Table only or with food, as held while the time's slot still offers it;
     * else the option it offers now, and why it changed.
     *
     * @param  ?array{start: CarbonImmutable, slot: TableBookingSlot}  $time
     * @return array{0: bool, 1: ?string}
     */
    private function optionStillOffered(?array $time, bool $food): array
    {
        if ($time === null || $time['slot']->allows($food)) {
            return [$food, null];
        }

        return [
            $time['slot']->bookingOptions()[0] === TableSlotOptions::WITH_FOOD,
            TableSlotOptions::onlyAt($time['slot'], $time['start']).' Your choice was changed to that; please check it before you book.',
        ];
    }

    /**
     * The plates of dishes still on the menu, held to each dish's limit per order
     * as it is now, and which were dropped. Prices are not kept: the form reads them.
     *
     * @param  array{food: bool, plates: array<int, int>, names: array<int, string>}  $held
     * @return array{0: array<int, int>, 1: ?string}
     */
    private function dishesStillOnTheMenu(int $storeId, array $held): array
    {
        if (! $held['food'] || $held['plates'] === []) {
            return [[], null];
        }

        $menu = $this->menu->forSeller($storeId);
        $plates = array_filter($held['plates'], fn (int $itemId): bool => $menu->has($itemId), ARRAY_FILTER_USE_KEY);

        foreach ($plates as $itemId => $count) {
            $plates[$itemId] = min($count, OrderQuantityLimit::for($menu->get($itemId)));
        }

        $gone = array_map(fn (int $itemId): string => '“'.($held['names'][$itemId] ?? 'A dish').'”', array_keys(array_diff_key($held['plates'], $plates)));

        return [$plates, match (count($gone)) {
            0 => null,
            1 => "{$gone[0]} is no longer available, so it was taken off your order.",
            default => implode(', ', $gone).' are no longer available, so they were taken off your order.',
        }];
    }

    private function tell(string $message, string $url, bool $failed): string
    {
        $this->session->flash(ContinueAfterSignIn::NOTICE, ['message' => $message, 'failed' => $failed, 'option' => null]);

        return $url;
    }
}
