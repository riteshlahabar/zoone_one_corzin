<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\BookingService;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The services of a booking made for several at once. A booking with one
 * service has no rows: its own columns are the whole story.
 */
trait HasSeveralServices
{
    /** In the order they are done. */
    public function services(): HasMany
    {
        return $this->hasMany(BookingService::class)->orderBy('position');
    }

    public function hasSeveralServices(): bool
    {
        return $this->services->isNotEmpty();
    }
}
