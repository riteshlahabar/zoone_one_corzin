<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One start time in a provider's weekly template: on `weekday` (ISO 1–7) a
 * job may start at `starts_at` (IST wall clock), `capacity` jobs at once.
 */
#[Fillable(['seller_id', 'weekday', 'starts_at', 'capacity'])]
class ProviderSlot extends Model
{
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /** "09:00" — the wall-clock start without seconds. */
    public function startLabel(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }
}
