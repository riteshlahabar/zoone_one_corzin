<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Models\PumpPhoto;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Support\Facades\DB;

/** Deletes one fuel price, EV charger, facility or photo of one pump. Nothing refers to them, so none is refused. */
final class DeletePumpDetailAction
{
    public function __construct(
        private readonly PumpDetailRepositoryContract $details,
        private readonly DeleteUnusedItemPhotosAction $photos,
    ) {}

    /** @throws PumpRefusedException when it is not this pump's */
    public function handle(PumpDetail $what, PumpOwner $owner, int $id): void
    {
        $row = $this->details->find($what, $owner, $id)
            ?? throw new PumpRefusedException("This {$what->noun()} no longer exists.", 'id');

        DB::transaction(function () use ($row): void {
            $row->delete();

            if ($row instanceof PumpPhoto) {
                DB::afterCommit(fn () => $this->photos->handle([$row->path], (int) $row->seller_id));
            }
        });
    }
}
