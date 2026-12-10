<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

/**
 * The identity and address fields a seller may change about its own store.
 *
 * Deliberately absent: slug (public URLs would break), super_category_id and
 * status (admin decisions). A seller cannot promote itself by posting a field.
 */
final readonly class StoreProfileData
{
    public function __construct(
        public string $storeName,
        public string $phone,
        public ?string $email,
        public ?string $gstin,
        public ?string $fssai,
        public string $addressLine,
        public string $city,
        public string $state,
        public string $pincode,
        public ?string $returnPolicy = null,
        public ?string $addressLine2 = null,
        public ?string $landmark = null,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        return new self(
            storeName: trim((string) $input['store_name']),
            phone: trim((string) $input['phone']),
            email: self::nullIfBlank($input['email'] ?? null),
            gstin: self::upperOrNull($input['gstin'] ?? null),
            fssai: self::nullIfBlank($input['fssai'] ?? null),
            addressLine: trim((string) $input['address_line']),
            city: trim((string) $input['city']),
            state: trim((string) $input['state']),
            pincode: trim((string) $input['pincode']),
            returnPolicy: self::nullIfBlank($input['return_policy'] ?? null),
            addressLine2: self::nullIfBlank($input['address_line_2'] ?? null),
            landmark: self::nullIfBlank($input['landmark'] ?? null),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'store_name' => $this->storeName,
            'phone' => $this->phone,
            'email' => $this->email,
            'gstin' => $this->gstin,
            'fssai' => $this->fssai,
            'address_line' => $this->addressLine,
            'address_line_2' => $this->addressLine2,
            'landmark' => $this->landmark,
            'city' => $this->city,
            'state' => $this->state,
            'pincode' => $this->pincode,
            'return_policy' => $this->returnPolicy,
        ];
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function upperOrNull(mixed $value): ?string
    {
        $value = self::nullIfBlank($value);

        return $value === null ? null : mb_strtoupper($value);
    }
}
