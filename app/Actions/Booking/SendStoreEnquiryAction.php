<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Data\StoreEnquiryData;
use App\Enums\BusinessType;
use App\Exceptions\BookingBlockedException;
use App\Models\Enquiry;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderOwner;

/**
 * A signed-in customer writes to a petrol pump or a trader. Only a publicly
 * listed store of those types can be asked: a place the admin added has nobody
 * to answer.
 */
final class SendStoreEnquiryAction
{
    public const MAX_QUANTITY = 60;

    public const MAX_GRADE = 60;

    public const MAX_PLACE = 120;

    public function __construct(
        private readonly SellerRepositoryContract $stores,
        private readonly TraderProductRepositoryContract $products,
    ) {}

    /** @throws BookingBlockedException on `message`, `product` or `quantity` */
    public function handle(int $customerId, int $storeId, StoreEnquiryData $data): Enquiry
    {
        $type = $this->stores->findPubliclyListed($storeId)?->businessType();

        if ($type === null || ! $type->enquiryOnly()) {
            throw new BookingBlockedException('This store is no longer available.', 'message');
        }

        $isTrader = $type === BusinessType::MarketYard;

        if (! $isTrader && $data->message === null) {
            throw new BookingBlockedException('Write your question.', 'message');
        }

        if ($isTrader) {
            $this->assertTraderCanAnswer($storeId, $data);
        }

        $cut = fn (?string $text, int $max): ?string => $isTrader && $text !== null ? mb_substr($text, 0, $max) : null;

        return Enquiry::query()->create([
            'customer_id' => $customerId,
            'seller_id' => $storeId,
            'trader_product_id' => $isTrader ? $data->productId : null,
            'quantity' => $cut($data->quantity, self::MAX_QUANTITY),
            'grade' => $cut($data->grade, self::MAX_GRADE),
            'place' => $cut($data->place, self::MAX_PLACE),
            'message' => $data->message === null ? null : mb_substr($data->message, 0, SendEnquiryAction::MAX_LENGTH),
        ]);
    }

    private function assertTraderCanAnswer(int $storeId, StoreEnquiryData $data): void
    {
        if ($data->quantity === null) {
            throw new BookingBlockedException('Enter the quantity you need.', 'quantity');
        }

        $product = $data->productId === null ? null : $this->products->find($data->productId, TraderOwner::store($storeId));

        if ($data->productId !== null && ($product === null || ! $product->is_active)) {
            throw new BookingBlockedException('This product is no longer listed. Choose another one.', 'product');
        }
    }
}
