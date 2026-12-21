<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Models\Coupon;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\SmallCopy;
use App\Support\OfferImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A seller adding, replacing or removing (rule 5) the image on one of their
 * coupons.
 *
 * The file goes to the public disk under `offers/{sellerId}/` with a random
 * name, reduced by PictureStore. The old file
 * is deleted only after the row points at the new one, and only when its
 * path is one this action could have written (OfferImagePath::isSafe).
 */
final class SaveCouponImageAction
{
    public const MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    /** Recommended landscape size, shown on the form. */
    public const RECOMMENDED = '1200 × 600 px';

    /** Width × height below which the offer card and page would blur it; checked by the form. */
    public const MIN_SIZE = [600, 300];

    public function __construct(private readonly PictureStore $pictures) {}

    public function handle(int $sellerId, Coupon $coupon, ?UploadedFile $upload, bool $remove = false): Coupon
    {
        abort_if((int) $coupon->seller_id !== $sellerId, 404);

        $current = $coupon->image_path;

        if ($upload === null && ! $remove) {
            return $coupon;
        }

        $next = $upload === null ? null : $this->store($sellerId, $upload);

        $coupon->forceFill(['image_path' => $next])->save();

        if ($current !== null && $current !== $next && OfferImagePath::isSafe($current, $sellerId)) {
            Storage::disk('public')->delete(SmallCopy::with($current));
        }

        return $coupon;
    }

    private function store(int $sellerId, UploadedFile $file): string
    {
        return $this->pictures->write(
            $this->pictures->prepare($file, PicturePurpose::Coupon), 'public', OfferImagePath::directory($sellerId), OfferImagePath::newName(),
        );
    }
}
