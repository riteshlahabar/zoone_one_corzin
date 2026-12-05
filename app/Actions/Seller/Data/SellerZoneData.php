<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Actions\Seller\Data\Concerns\NormalisesWallClock;
use App\Enums\DeliveryType;
use App\Support\Money;

/** The serviceability and trading-hours settings an admin may change. */
final readonly class SellerZoneData
{
    use NormalisesWallClock;

    public function __construct(
        public string $lat,
        public string $lng,
        public string $zoneRadiusKm,
        public DeliveryType $deliveryType,
        public string $opensAt,
        public string $closesAt,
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
            opensAt: self::wallClock($input['opens_at']),
            closesAt: self::wallClock($input['closes_at']),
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
            'opens_at' => $this->opensAt,
            'closes_at' => $this->closesAt,
            'is_open' => $this->isOpen,
            'min_order_paise' => $this->minOrder?->toPaise(),
        ];
    }
}
