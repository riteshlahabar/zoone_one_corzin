<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

use App\Support\Money;

/**
 * One package under a service, as the seller typed it. Prices arrive in
 * rupees and leave in paise; durations in minutes.
 */
final readonly class ServicePackageData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public Money $price,
        public ?Money $compareAt,
        public int $durationMin,
        public int $durationMax,
        public bool $isInStock,
    ) {}

    /** @param array<string, mixed> $input */
    public static function fromArray(array $input): self
    {
        $compare = trim((string) ($input['compare_at_rupees'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));

        return new self(
            name: trim((string) $input['name']),
            description: $description === '' ? null : $description,
            price: Money::fromRupees((string) $input['price_rupees']),
            compareAt: $compare === '' ? null : Money::fromRupees($compare),
            durationMin: (int) $input['duration_min_minutes'],
            durationMax: (int) $input['duration_max_minutes'],
            isInStock: (bool) ($input['is_in_stock'] ?? true),
        );
    }
}
