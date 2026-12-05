<?php

declare(strict_types=1);

namespace App\Actions\Order\Data;

use App\Models\Address;

/**
 * The address snapshot an order carries.
 *
 * Its own object because the copy is the point: orders.delivery_* is not a
 * foreign key to addresses, so a customer editing or deleting a saved address
 * can never change where an order already in flight was sent.
 */
final readonly class DeliveryAddressData
{
    public function __construct(
        public string $name,
        public string $phone,
        public string $addressLine,
        public string $city,
        public string $pincode,
        public ?string $lat,
        public ?string $lng,
    ) {}

    public static function fromAddress(Address $address): self
    {
        return new self(
            name: (string) $address->contact_name,
            phone: (string) $address->contact_phone,
            addressLine: (string) $address->address_line,
            city: (string) $address->city,
            pincode: (string) $address->pincode,
            lat: $address->lat === null ? null : (string) $address->lat,
            lng: $address->lng === null ? null : (string) $address->lng,
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'delivery_name' => $this->name,
            'delivery_phone' => $this->phone,
            'delivery_address_line' => $this->addressLine,
            'delivery_city' => $this->city,
            'delivery_pincode' => $this->pincode,
            'delivery_lat' => $this->lat,
            'delivery_lng' => $this->lng,
        ];
    }
}
