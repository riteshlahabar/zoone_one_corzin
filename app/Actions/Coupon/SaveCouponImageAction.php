<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Models\Coupon;
use App\Support\OfferImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A seller adding, replacing or removing (rule 5) the image on one of their
 * coupons.
 *
 * The file goes to the public disk under `offers/{sellerId}/` with a random
 * name and an extension guessed from its content, never the client's name.
 * Mime and size are validated by the form and re-checked here. The old file
 * is deleted only after the row points at the new one, and only when its
 * path is one this action could have written (OfferImagePath::isSafe).
 */
final class SaveCouponImageAction
{
    public const MAX_KILOBYTES = 2048;

    /** Recommended landscape size, shown on the form. */
    public const RECOMMENDED = '1200 × 600 px';

    /** Width × height below which the offer card and page would blur it; checked by the form. */
    public const MIN_SIZE = [600, 300];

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
            Storage::disk('public')->delete($current);
        }

        return $coupon;
    }

    private function store(int $sellerId, UploadedFile $file): string
    {
        $extension = strtolower((string) $file->guessExtension());

        if (! in_array($extension, OfferImagePath::EXTENSIONS, true)) {
            throw new RuntimeException('Upload the offer image as a JPG, PNG or WebP image.');
        }

        if ($file->getSize() > self::MAX_KILOBYTES * 1024) {
            throw new RuntimeException('The offer image must be 2 MB or smaller.');
        }

        $path = $file->storeAs(OfferImagePath::directory($sellerId), OfferImagePath::newFilename($extension), 'public');

        if ($path === false) {
            throw new RuntimeException('The offer image could not be stored. Please try again.');
        }

        return $path;
    }
}
