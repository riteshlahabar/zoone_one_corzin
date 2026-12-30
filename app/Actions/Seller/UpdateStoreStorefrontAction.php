<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Actions\Seller\Data\StoreStorefrontData;
use App\Enums\BusinessType;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\Facility;
use App\Models\Seller;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\ReducedPicture;
use App\Pictures\SmallCopy;
use App\Support\SellerItemKinds;
use App\Support\StoreDescription;
use App\Support\StoreImagePath;
use Illuminate\Support\Facades\Storage;

/**
 * A seller updating its public face: description, prep time, logo, cover and,
 * for a lodge, the facilities all its rooms share.
 *
 * Images are reduced and stored by PictureStore on the public disk
 * (public/uploads) under a generated name in `stores/{id}/`. A saved
 * image can be replaced or removed (rule 5); the old file is deleted either way.
 */
final class UpdateStoreStorefrontAction
{
    /** Extensions guessed from the file's content, not its name. */
    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const LOGO_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public const COVER_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public function __construct(private readonly PictureStore $pictures) {}

    /** @throws LodgingRefusedException on `facilities` or `facilities.{index}` */
    public function handle(Seller $seller, StoreStorefrontData $data): Seller
    {
        $attributes = [
            'description' => StoreDescription::fromInput((string) $data->description),
            'prep_minutes' => max(1, $data->prepMinutes),
        ];

        if ($data->facilities !== null && SellerItemKinds::type($seller) === BusinessType::Lodging) {
            $attributes['facilities'] = Facility::toStore($data->facilities);
        }

        // Both are checked before either is written or an old one deleted.
        $logo = $data->logo === null ? null : $this->pictures->prepare($data->logo, PicturePurpose::StoreLogo);
        $cover = $data->cover === null ? null : $this->pictures->prepare($data->cover, PicturePurpose::StoreCover);

        $attributes['logo_path'] = $this->nextPath($seller, 'logo', $seller->logo_path, $logo, $data->removeLogo);
        $attributes['cover_path'] = $this->nextPath($seller, 'cover', $seller->cover_path, $cover, $data->removeCover);

        $seller->update($attributes);

        return $seller->refresh();
    }

    /** The path the column should hold after this save; old files are cleaned up. */
    private function nextPath(Seller $seller, string $kind, ?string $current, ?ReducedPicture $upload, bool $remove): ?string
    {
        if ($upload !== null) {
            $path = $this->pictures->write(
                $upload, 'public', StoreImagePath::directory((int) $seller->getKey()), $kind.'-'.bin2hex(random_bytes(12)),
            );

            $this->discard($seller, $current);

            return $path;
        }

        if ($remove) {
            $this->discard($seller, $current);

            return null;
        }

        return $current;
    }

    /** Only a file this action wrote for this store is ever deleted. */
    private function discard(Seller $seller, ?string $path): void
    {
        if (StoreImagePath::isSafe($path, (int) $seller->getKey())) {
            Storage::disk('public')->delete(SmallCopy::with($path));
        }
    }
}
