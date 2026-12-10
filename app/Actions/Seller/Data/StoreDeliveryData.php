<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Enums\DeliveryType;
use InvalidArgumentException;

/** Where a store sits and how it hands over orders. Where it sells is SalesCoverageData. */
final readonly class StoreDeliveryData
{
    public function __construct(
        public string $lat,
        public string $lng,
        public DeliveryType $deliveryType,
    ) {}

    /**
     * The fulfilment comes from two switches, home delivery and pickup, and is
     * stored as the existing delivery_type. Both off is refused by the screen;
     * should it slip through, it is a store with nothing to offer, so it fails.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $type = DeliveryType::fromToggles(
            (bool) ($input['offers_delivery'] ?? false),
            (bool) ($input['offers_pickup'] ?? false),
        ) ?? throw new InvalidArgumentException('A store must offer home delivery, pickup or both.');

        return new self(
            lat: (string) $input['lat'],
            lng: (string) $input['lng'],
            deliveryType: $type,
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'lat' => $this->lat,
            'lng' => $this->lng,
            'delivery_type' => $this->deliveryType->value,
        ];
    }
}
