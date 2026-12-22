<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\IstDate;

/** App\Support\OpeningDay for a row with opens_at, closes_at and is_closed. */
trait IsOpeningDay
{
    public function isOvernight(): bool
    {
        return (string) $this->opens_at > (string) $this->closes_at;
    }

    public function label(): string
    {
        return $this->is_closed
            ? 'Closed'
            : IstDate::time((string) $this->opens_at).' – '.IstDate::time((string) $this->closes_at);
    }
}
