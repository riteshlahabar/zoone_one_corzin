<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use App\Enums\BusinessType;

/**
 * What someone opening a store may state about themselves and it.
 *
 * Deliberately absent, and each for the same reason — a posted field is how a
 * signup promotes itself:
 *   role, is_active   the account's, set by RegisterSellerAction
 *   status            the approval workflow's, Pending until an admin says so
 *   slug              derived from the store name, never typed
 *   lat, lng          the pincode centroid's, never typed
 *   (city and state are typed, but the state must be the pincode's own;
 *    left blank they fall back to the centroid's)
 *   commission        admin's, through SetSellerCommissionAction
 *
 * gstin and fssai are absent as well, but for a different reason: they belong
 * to KYC, which is a screen of its own the store reaches after signing in.
 */
final readonly class SellerRegistrationData
{
    public function __construct(
        public string $ownerName,
        public string $email,
        public string $phone,
        public string $password,
        public ?BusinessType $businessType,
        public ?int $categoryId,
        public string $storeName,
        public string $addressLine,
        public string $pincode,
        public ?string $addressLine2 = null,
        public ?string $landmark = null,
        public string $city = '',
        public string $state = '',
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        return new self(
            ownerName: trim((string) $input['owner_name']),
            // Lowercased for the reason the other two front doors do it: the
            // login lookup is case-sensitive under utf8mb4_bin, so a
            // capitalised address saved here would never match at sign-in.
            email: mb_strtolower(trim((string) $input['email'])),
            phone: trim((string) $input['phone']),
            password: (string) $input['password'],
            businessType: BusinessType::tryFrom((string) ($input['business_type'] ?? '')),
            categoryId: empty($input['category_id']) ? null : (int) $input['category_id'],
            storeName: trim((string) $input['store_name']),
            addressLine: trim((string) $input['address_line']),
            pincode: trim((string) $input['pincode']),
            addressLine2: trim((string) ($input['address_line_2'] ?? '')) ?: null,
            landmark: trim((string) ($input['landmark'] ?? '')) ?: null,
            city: trim((string) ($input['city'] ?? '')),
            state: trim((string) ($input['state'] ?? '')),
        );
    }
}
