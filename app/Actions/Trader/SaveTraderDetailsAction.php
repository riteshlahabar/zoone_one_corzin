<?php

declare(strict_types=1);

namespace App\Actions\Trader;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Trader\Data\TraderDetailsData;
use App\Models\TraderDetail;
use App\Repositories\Contracts\TraderDetailRepositoryContract;
use App\Trader\TraderOwner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Writes what a trader says about the business: the store's own, or a nearby
 * place's. Only a store has photos here; a place has place_photos.
 */
final class SaveTraderDetailsAction
{
    public function __construct(
        private readonly TraderDetailRepositoryContract $details,
        private readonly StoreItemPhotosAction $files,
        private readonly DeleteUnusedItemPhotosAction $cleanup,
    ) {}

    /** @param  list<string|UploadedFile|ItemPhotoReplacement>|null  $photos  cover first; null leaves them as they are */
    public function handle(TraderOwner $owner, TraderDetailsData $data, ?array $photos = null): TraderDetail
    {
        return DB::transaction(function () use ($owner, $data, $photos): TraderDetail {
            $detail = $this->details->of($owner) ?? new TraderDetail($owner->columns());
            $before = $detail->photos ?? [];
            $detail->fill($data->attributes);

            if ($photos !== null && $owner->isStore()) {
                $detail->photos = $this->files->handle((int) $owner->sellerId, null, $photos, $before);
                $removed = array_diff($before, $detail->photos);
                DB::afterCommit(fn () => $this->cleanup->handle($removed, (int) $owner->sellerId));
            }

            $detail->save();
            $detail->dealsIn()->sync($data->dealsIn);

            return $detail->unsetRelations();
        });
    }
}
