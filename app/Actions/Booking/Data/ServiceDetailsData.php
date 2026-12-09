<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

use App\Support\Money;

/**
 * The service-only half of the seller's service form: what a product has no
 * use for. Name, category, description and price travel in ItemData.
 */
final readonly class ServiceDetailsData
{
    public function __construct(
        public ?Money $compareAt,
        public int $durationMin,
        public int $durationMax,
        public bool $atCustomer,
        public bool $atProvider,
        public string $visitFeeRupees,
    ) {}

    /** @param array<string, mixed> $input */
    public static function fromArray(array $input): self
    {
        $compare = trim((string) ($input['compare_at_rupees'] ?? ''));

        return new self(
            compareAt: $compare === '' ? null : Money::fromRupees($compare),
            durationMin: (int) $input['duration_min_minutes'],
            durationMax: (int) $input['duration_max_minutes'],
            atCustomer: (bool) ($input['serves_at_customer'] ?? false),
            atProvider: (bool) ($input['serves_at_provider'] ?? false),
            visitFeeRupees: trim((string) ($input['visit_fee_rupees'] ?? '')),
        );
    }
}
