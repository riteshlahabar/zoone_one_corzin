<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Data;

use App\Enums\DiningArea;

final readonly class DiningTableData
{
    /** @param  int  $bookingChargePaise  what booking it "table only" costs; 0 = free */
    public function __construct(
        public string $name,
        public int $seats,
        public DiningArea $area,
        public bool $isActive,
        public int $bookingChargePaise = 0,
    ) {}
}
