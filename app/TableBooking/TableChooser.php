<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Enums\TableChoiceState;
use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use Illuminate\Support\Collection;

/**
 * The tables of a restaurant as one party sees them in one of its free times
 * (TableAvailability::$times). The booking page draws them,
 * PlaceTableBookingAction books by them and ChangeTableBookingTimeAction
 * keeps a table by them, so all follow one rule. A walk-in is simply Booked
 * here. A bigger table than the party needs may be chosen.
 */
final class TableChooser
{
    public function __construct(private readonly DiningTableRepositoryContract $tables) {}

    /**
     * @param  array{taken: list<int>}  $time
     * @return Collection<int, TableChoice> by name, the ones that cannot be chosen too
     */
    public function at(int $sellerId, array $time, int $guests): Collection
    {
        return $this->tables->byNameForSeller($sellerId)
            ->map(fn (DiningTable $table): TableChoice => new TableChoice($table, $this->state($table, $time, $guests)));
    }

    /**
     * The chosen table, looked up among the store's own, while the party can still have it.
     *
     * @param  array{taken: list<int>}  $time
     * @param  string  $title  how the page named it: a table deleted meanwhile has no name here
     */
    public function choose(int $sellerId, int $tableId, array $time, int $guests, string $title = ''): DiningTable
    {
        $table = $this->tables->findForSeller($tableId, $sellerId);
        $state = $table === null ? TableChoiceState::Closed : $this->state($table, $time, $guests);

        if ($table !== null && $state === TableChoiceState::Available) {
            return $table;
        }

        $title = $table?->title() ?? ($title === '' ? 'That table' : $title);

        throw new TableBookingRefusedException($state === TableChoiceState::TooSmall
            ? "{$title} is too small for {$guests} guests. Please choose another table."
            : "{$title} is not free any more. Please choose another table.", 'table');
    }

    /**
     * The table a moved booking already has, while the party can still have it in the new time.
     *
     * @param  array{taken: list<int>}  $time  read without the booking itself
     */
    public function keep(int $sellerId, int $tableId, array $time, int $guests): ?DiningTable
    {
        $table = $this->tables->findForSeller($tableId, $sellerId);

        return $table !== null && $this->state($table, $time, $guests) === TableChoiceState::Available ? $table : null;
    }

    /** @param  array{taken: list<int>}  $time */
    private function state(DiningTable $table, array $time, int $guests): TableChoiceState
    {
        return match (true) {
            in_array((int) $table->id, $time['taken'], true) => TableChoiceState::Booked,
            ! $table->is_active => TableChoiceState::Closed,
            $table->seats < $guests => TableChoiceState::TooSmall,
            default => TableChoiceState::Available,
        };
    }
}
