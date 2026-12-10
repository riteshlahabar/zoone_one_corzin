<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Enums\DeliveryType;
use App\Support\Money;

/**
 * The serviceability and trading settings an admin may change. Weekly hours
 * and holidays are the seller's own, set on the seller panel's timings screen.
 */
final readonly class SellerZoneData
{
    public function __construct(
        public string $lat,
        public string $lng,
        public string $zoneRadiusKm,
        public DeliveryType $deliveryType,
        public bool $isOpen,
        public ?Money $minOrder,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $minOrder = trim((string) ($input['min_order_rupees'] ?? ''));

        return new self(
            lat: (string) $input['lat'],
            lng: (string) $input['lng'],
            zoneRadiusKm: (string) $input['zone_radius_km'],
            deliveryType: DeliveryType::from((string) $input['delivery_type']),
            isOpen: (bool) ($input['is_open'] ?? false),
            minOrder: $minOrder === '' ? null : Money::fromRupees($minOrder),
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
            'is_open' => $this->isOpen,
            'min_order_paise' => $this->minOrder?->toPaise(),
        ];
    }
}
