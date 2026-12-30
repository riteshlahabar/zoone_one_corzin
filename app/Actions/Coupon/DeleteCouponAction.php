<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Exceptions\DeleteBlockedException;
use App\Models\Coupon;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\OfferImagePath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A seller deleting one of their own coupons for good, with its image. The
 * store id is the caller's CurrentStore. Baskets holding the coupon lose it
 * (carts.coupon_id is null on delete) and show the normal price.
 *
 * Refused once any order or booking used it, cancelled ones included, and
 * while ZooneOne blocks it: the seller could make the same code again and
 * undo the block.
 */
final class DeleteCouponAction
{
    public function __construct(private readonly CouponRepositoryContract $coupons) {}

    /** @throws DeleteBlockedException */
    public function handle(int $sellerId, Coupon $coupon): void
    {
        // Retried: an order being placed right now holds the coupon row, and
        // the database may end this side of the deadlock. The retry sees its use.
        DB::transaction(function () use ($sellerId, $coupon): void {
            // The same lock RedeemCouponAction takes, so no use can slip in here.
            $locked = $this->coupons->lockForRedemption((int) $coupon->id);

            if ($locked === null) {
                return;
            }

            abort_if((int) $locked->seller_id !== $sellerId, 404);
            $this->assertDeletable($locked);

            $image = $locked->image_path;
            $locked->delete();
            DB::afterCommit(fn () => $this->deleteImage($image, $sellerId));
        }, attempts: 3);
    }

    /** @throws DeleteBlockedException */
    private function assertDeletable(Coupon $coupon): void
    {
        if ($coupon->isBlocked()) {
            throw DeleteBlockedException::refused('coupon', 'ZooneOne has blocked this coupon, so it cannot be deleted.');
        }

        $uses = $this->coupons->allUses((int) $coupon->id);
        $inUse = array_filter([
            str('order')->plural($uses['orders'])->value() => $uses['orders'],
            str('booking')->plural($uses['bookings'])->value() => $uses['bookings'],
        ]);

        if ($inUse !== []) {
            throw DeleteBlockedException::because('coupon', $inUse, 'Cancelled ones count too. Switch it off in Edit instead.');
        }
    }

    /** Only a path SaveCouponImageAction could have written. */
    private function deleteImage(?string $path, int $sellerId): void
    {
        if (OfferImagePath::isSafe($path, $sellerId)) {
            Storage::disk('public')->delete(SmallCopy::with((string) $path));
        }
    }
}
