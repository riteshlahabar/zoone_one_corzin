<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Actions\Pump\Data\PumpFacilityData;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Models\PumpFacility;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Database\UniqueConstraintViolationException;

/** Adds or edits one facility of one pump; a pump has one row per facility. */
final class SavePumpFacilityAction
{
    public function __construct(private readonly PumpDetailRepositoryContract $details) {}

    /**
     * @param  ?int  $id  null adds one
     *
     * @throws PumpRefusedException on `facility`
     */
    public function handle(PumpOwner $owner, PumpFacilityData $data, ?int $id = null): PumpFacility
    {
        $facility = $id === null ? new PumpFacility($owner->attributes()) : $this->details->find(PumpDetail::Facility, $owner, $id)
            ?? throw new PumpRefusedException('This facility no longer exists.', 'facility');

        try {
            $facility->fill(['facility' => $data->facility, 'status' => $data->status])->save();
        } catch (UniqueConstraintViolationException) {
            throw new PumpRefusedException("You already have {$data->facility->label()}. Edit that one instead.", 'facility');
        }

        return $facility;
    }
}
