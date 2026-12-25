<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Exceptions\LodgingRefusedException;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * The walk-in guests left early: tonight and the nights after it are free
 * again, and the nights already spent stay as they were.
 */
final class EndRoomWalkInAction
{
    use LocksTheLodge;

    public function __construct(private readonly LodgingWalkInRepositoryContract $walkIns) {}

    /** @throws LodgingRefusedException on `room` (not this lodge's walk-in, or it is over already) */
    public function handle(int $sellerId, int $walkInId): void
    {
        DB::transaction(function () use ($sellerId, $walkInId): void {
            $this->lockStore($sellerId);
            $today = IstDate::today();
            $walkIn = $this->walkIns->findForSeller($walkInId, $sellerId)
                ?? throw new LodgingRefusedException('This walk-in no longer exists.', 'room');

            if ($walkIn->check_out <= $today) {
                throw new LodgingRefusedException('This walk-in is already over.', 'room');
            }

            $walkIn->check_in < $today
                ? $walkIn->update(['check_out' => $today->format('Y-m-d')])
                : $walkIn->delete();
        });
    }
}
