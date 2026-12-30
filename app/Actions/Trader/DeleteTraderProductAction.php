<?php

declare(strict_types=1);

namespace App\Actions\Trader;

use App\Exceptions\DeleteBlockedException;
use App\Exceptions\TraderRefusedException;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderOwner;
use App\Trader\TraderPhoto;
use Illuminate\Support\Facades\DB;

/** Deletes a trader's product and its photo, unless a customer sent an enquiry about it. */
final class DeleteTraderProductAction
{
    public function __construct(private readonly TraderProductRepositoryContract $products) {}

    /**
     * @throws DeleteBlockedException it has an enquiry; the message says to switch it off instead
     * @throws TraderRefusedException on `product` (not this owner's)
     */
    public function handle(TraderOwner $owner, int $productId): void
    {
        $product = $this->products->find($productId, $owner) ?? throw new TraderRefusedException('This product no longer exists.', 'product');
        $enquiries = $this->products->enquiryCount($productId);

        if ($enquiries > 0) {
            throw DeleteBlockedException::because('product', [$enquiries === 1 ? 'enquiry' : 'enquiries' => $enquiries], 'Switch it off instead.');
        }

        $product->delete();
        DB::afterCommit(fn () => TraderPhoto::delete([$product->photo_path], $owner));
    }
}
