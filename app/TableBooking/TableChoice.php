<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Enums\TableChoiceState;
use App\Models\DiningTable;

/** One table of a restaurant, and whether a party can have it in the time it chose. */
final readonly class TableChoice
{
    public function __construct(public DiningTable $table, public TableChoiceState $state) {}
}
