<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Enums\DeliveryType;

/** Where a store sits and how far it serves. */
final readonly class StoreDeliveryData
{
    public function __construct(
        public string $lat,
        public string $lng,
        public string $zoneRadiusKm,
        public DeliveryType $deliveryType,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        return new self(
            lat: (string) $input['lat'],
            lng: (string) $input['lng'],
            zoneRadiusKm: (string) $input['zone_radius_km'],
            deliveryType: DeliveryType::from((string) $input['delivery_type']),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'lat' => $this->lat,
            'lng' => $this->lng,
            'zone_radius_km' => $this->zoneRadiusKm,
            'delivery_type' => $this->deliveryType->value,
        ];
    }
}
