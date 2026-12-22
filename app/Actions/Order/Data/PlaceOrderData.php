<?php

declare(strict_types=1);

namespace App\Actions\Order\Data;

use App\Enums\DeliveryType;
use App\Models\Address;
use App\Models\Cart;

/**
 * What checkout decided: this basket, fulfilled this way, to this address.
 *
 * Two named constructors rather than a free choice of type, so a pickup order
 * cannot be built carrying an address. Delivery takes a nullable one — a
 * customer who has not chosen yet is a real state, and PlaceOrderAction
 * refuses it rather than this object pretending it cannot happen.
 *
 * The cart must have been loaded through CartRepository, which scopes it to the
 * signed-in customer; PlaceOrderAction reads the customer off the cart and
 * never off a request.
 */
final readonly class PlaceOrderData
{
    private function __construct(
        public Cart $cart,
        public DeliveryType $deliveryType,
        public ?Address $address,
        // Consolidated requirements 7.1–7.3: COD or online, and the reference
        // shared by every store order of one checkout.
        public string $paymentMethod = self::COD,
        public ?string $checkoutReference = null,
        // "Buy Now": order just this cart line; null orders the ticked lines.
        public ?int $onlyLineId = null,
    ) {}

    public const COD = 'cod';

    public const ONLINE = 'online';

    public function paidBy(string $method, string $checkoutReference): self
    {
        return new self($this->cart, $this->deliveryType, $this->address, $method === self::ONLINE ? self::ONLINE : self::COD, $checkoutReference, $this->onlyLineId);
    }

    public function onlyLine(?int $lineId): self
    {
        return new self($this->cart, $this->deliveryType, $this->address, $this->paymentMethod, $this->checkoutReference, $lineId);
    }

    public function isOnline(): bool
    {
        return $this->paymentMethod === self::ONLINE;
    }

    public static function delivery(Cart $cart, ?Address $address): self
    {
        return new self($cart, DeliveryType::Seller, $address);
    }

    public static function pickup(Cart $cart): self
    {
        return new self($cart, DeliveryType::Pickup, null);
    }

    public function isDelivery(): bool
    {
        return $this->deliveryType !== DeliveryType::Pickup;
    }
}
