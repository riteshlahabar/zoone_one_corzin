<?php

declare(strict_types=1);

namespace App\Actions\Pump;

use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Actions\Catalog\StoreItemPhotosAction;
use App\Enums\PumpDetail;
use App\Exceptions\PictureRefusedException;
use App\Exceptions\PumpRefusedException;
use App\Models\PumpPhoto;
use App\Pump\PumpOwner;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Adds a photo to a seller's petrol pump, or puts another picture in its place.
 * Files are checked, reduced and kept as item photos are, and as many are
 * allowed. The replaced file is deleted.
 */
final class SavePumpPhotoAction
{
    public const MAX = StoreItemPhotosAction::MAX;

    public function __construct(
        private readonly PumpDetailRepositoryContract $details,
        private readonly StoreItemPhotosAction $files,
        private readonly DeleteUnusedItemPhotosAction $cleanup,
    ) {}

    /**
     * @param  ?int  $id  null adds one
     *
     * @throws PumpRefusedException on `photo`
     * @throws PictureRefusedException a photo that cannot be used
     */
    public function handle(int $sellerId, UploadedFile $file, ?int $id = null): PumpPhoto
    {
        $owner = PumpOwner::store($sellerId);

        if ($id === null && $this->details->rows(PumpDetail::Photo, $owner)->count() >= self::MAX) {
            throw new PumpRefusedException('You can add at most '.self::MAX.' photos. Replace or delete one instead.', 'photo');
        }

        $photo = $id === null ? new PumpPhoto(['seller_id' => $sellerId]) : $this->details->find(PumpDetail::Photo, $owner, $id)
            ?? throw new PumpRefusedException('This photo no longer exists.', 'photo');
        $before = $photo->path;

        return DB::transaction(function () use ($photo, $file, $sellerId, $before): PumpPhoto {
            $photo->fill(['path' => $this->files->handle($sellerId, null, [$file], [])[0]])->save();
            DB::afterCommit(fn () => $this->cleanup->handle([$before], $sellerId));

            return $photo;
        });
    }
}
