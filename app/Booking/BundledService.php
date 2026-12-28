<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Item;
use App\Support\Money;
use App\Support\ServiceDuration;

/** One service of a ServiceBundle, with the package chosen for it. */
final readonly class BundledService
{
    public function __construct(
        public Item $service,
        public Item $package,
    ) {}

    public function price(): Money
    {
        return Money::fromPaise((int) $this->package->price_paise);
    }

    public function duration(): ServiceDuration
    {
        return new ServiceDuration($this->package->duration_min_minutes, $this->package->duration_max_minutes);
    }
}
