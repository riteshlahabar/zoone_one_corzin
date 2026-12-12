<?php

declare(strict_types=1);

namespace App\Actions\Commission\Data;

use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Validated input for a shared commission slab.
 *
 * The rate arrives as a percentage a human typed and leaves as basis points,
 * because a float rate would round differently on every order it priced.
 * 10.00% becomes 1000 bps, once, here.
 *
 * `seller_id` is deliberately absent: a per-seller override is never created
 * through this DTO. It belongs to SetSellerCommissionAction, which has to close
 * the outgoing override in the same transaction.
 */
final readonly class CommissionSlabData
{
    public function __construct(
        public string $name,
        public ?string $businessType,
        public int $rateBps,
        public Money $flatFee,
        public CarbonImmutable $effectiveFrom,
        public ?CarbonImmutable $effectiveTo,
        public bool $isActive,
        public ?int $categoryId = null,
    ) {}

    /** @param  array<string, mixed>  $input  Already validated by the screen's rules(). */
    public static function fromArray(array $input): self
    {
        return new self(
            name: trim((string) $input['name']),
            businessType: in_array($input['business_type'] ?? null, ['product', 'food', 'service'], true) ? $input['business_type'] : null,
            rateBps: self::bpsFromPercent($input['rate_percent'] ?? 0),
            flatFee: Money::fromRupees($input['flat_fee_rupees'] ?? 0),
            effectiveFrom: IstDate::parseDate((string) $input['effective_from']) ?? IstDate::today(),
            effectiveTo: IstDate::parseDate(self::nullIfBlank($input['effective_to'] ?? null)),
            isActive: (bool) ($input['is_active'] ?? true),
            categoryId: (int) ($input['category_id'] ?? 0) > 0 ? (int) $input['category_id'] : null,
        );
    }

    /** @return array<string, mixed> Column values for the model. */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'business_type' => $this->businessType,
            'category_id' => $this->categoryId,
            'rate_bps' => $this->rateBps,
            'flat_fee_paise' => $this->flatFee->toPaise(),
            'effective_from' => $this->effectiveFrom->toDateString(),
            'effective_to' => $this->effectiveTo?->toDateString(),
            'is_active' => $this->isActive,
        ];
    }

    /** A window that closes before it opens would be effective on no day at all. */
    public function closesBeforeItOpens(): bool
    {
        return $this->effectiveTo !== null
            && $this->effectiveTo->lessThan($this->effectiveFrom);
    }

    /** Percent typed by a human, held as basis points so the rate is never a float. */
    private static function bpsFromPercent(mixed $percent): int
    {
        return (int) round((float) $percent * 100);
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return ($value === null || $value === '') ? null : (string) $value;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
