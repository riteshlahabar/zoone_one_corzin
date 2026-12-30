<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Database\Eloquent\Model;

/** Shows one fuel price, EV charger, facility or photo to customers, or hides it. */
final class SetPumpDetailActiveAction
{
    public function __construct(private readonly PumpDetailRepositoryContract $details) {}

    /** @throws PumpRefusedException when it is not this pump's */
    public function handle(PumpDetail $what, PumpOwner $owner, int $id, bool $active): Model
    {
        $row = $this->details->find($what, $owner, $id)
            ?? throw new PumpRefusedException("This {$what->noun()} no longer exists.", 'id');
        $row->update(['is_active' => $active]);

        return $row;
    }
}
