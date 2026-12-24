<?php

declare(strict_types=1);

namespace Modules\Customer\TableBooking\Livewire\Concerns;

use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\TableBooking\TableChooser;
use Livewire\Attributes\Locked;

/**
 * The table the customer taps once a time is chosen. The browser sends only
 * its id; TableChooser finds it among this store's own tables on every
 * request, with its seats, state and charge, and the booking action does so
 * again under the store's lock.
 */
trait PicksATable
{
    public string $table = '';

    /** How the page named it, to say which one is gone. */
    #[Locked]
    public string $tableTitle = '';

    /** An older message goes with the choice it was about; chosenTable() says again what does not fit. */
    public function updatedPicksATable(string $property): void
    {
        if ($property === 'table') {
            $this->tableTitle = '';
        }

        if (in_array($property, ['table', 'guests', 'date'], true)) {
            $this->resetValidation('table');
        }
    }

    /**
     * The chosen table while the party can have it at the chosen time. One
     * that was taken, closed or deleted, or is too small now, is let go and
     * the form says so. Until a time is chosen the choice waits.
     *
     * @param  ?array{taken: list<int>}  $time
     */
    private function chosenTable(?array $time, int $guests): ?DiningTable
    {
        if ($time === null || $this->table === '') {
            return null;
        }

        try {
            $table = app(TableChooser::class)->choose($this->storeId, (int) $this->table, $time, $guests, $this->tableTitle);
        } catch (TableBookingRefusedException $e) {
            $this->table = '';
            $this->addError('table', $e->getMessage());

            return null;
        }

        $this->tableTitle = $table->title();

        return $table;
    }

    /** @return array<string, list<string>> */
    private function tableRules(): array
    {
        return ['table' => ['bail', 'required', 'integer']];
    }

    /** @return array<string, string> */
    private function tableMessages(): array
    {
        return ['table.required' => 'Choose a table.', 'table.integer' => 'Choose one of the tables shown.'];
    }
}
