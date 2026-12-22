<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TableFoodMenuRepositoryContract;
use App\Support\IstDate;
use App\TableBooking\TableAvailability;
use App\TableBooking\TableBookingDoor;
use App\TableBooking\TableCalendar;
use Illuminate\Contracts\Session\Session;
use Modules\Customer\TableBooking\Support\KeptTableChoices;

/**
 * After sign-in, checks a guest's held table choices again and hands them to
 * the table form (KeptTableChoices). A time no longer free is left empty, a
 * dish no longer on the menu is dropped, and the form says why. Nothing is
 * booked or paid here: the customer presses the button on the form, and
 * PlaceTableBookingAction checks everything once more.
 */
final class ContinueHeldTable
{
    public function __construct(
        private readonly Session $session,
        private readonly TableBookingDoor $door,
        private readonly SellerRepositoryContract $sellers,
        private readonly TableCalendar $calendar,
        private readonly TableFoodMenuRepositoryContract $menu,
        private readonly KeptTableChoices $kept,
    ) {}

    /**
     * The page to open.
     *
     * @param  array{table: int, date: string, time: string, guests: int, food: bool, plates: array<int, int>, names: array<int, string>, expired: bool}  $held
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

        $slotProblem = $this->slotProblem((int) $store->id, $held);
        [$plates, $dishProblem] = $this->dishesStillOnTheMenu((int) $store->id, $held);

        $this->kept->keep((int) $store->id, [
            'date' => $held['date'],
            'time' => $slotProblem === null ? $held['time'] : '',
            'guests' => $held['guests'],
            'food' => $held['food'],
            'plates' => $plates,
        ], array_filter([
            // A whole day's reason is shown where the times are listed already.
            'time' => $slotProblem === TableAvailability::TAKEN ? $slotProblem : null,
            'dishes' => $dishProblem,
        ]));

        $problems = array_filter([$slotProblem, $dishProblem]);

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
     * Why the held time cannot be booked now (full, closed or past), or null when it is free.
     *
     * @param  array{date: string, time: string, guests: int}  $held
     */
    private function slotProblem(int $storeId, array $held): ?string
    {
        $day = IstDate::tryParse($held['date'])?->startOfDay();
        $availability = $day === null ? null : $this->calendar->on($storeId, $day, $held['guests']);

        if ($availability?->notice !== null) {
            return $availability->notice;
        }

        return isset($availability?->times[$held['time']]) ? null : TableAvailability::TAKEN;
    }

    /**
     * The plates of dishes still on the menu, and which were dropped. Prices are not kept: the form reads them.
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
