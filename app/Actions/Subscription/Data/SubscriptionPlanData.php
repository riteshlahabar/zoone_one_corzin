<?php

declare(strict_types=1);

namespace App\Actions\Subscription\Data;

use App\Support\Money;

/** Validated input for a subscription plan. Rupees in, paise out, once, here. */
final readonly class SubscriptionPlanData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public Money $price,
        public int $durationMonths,
        public bool $isActive,
        /** @var list<int> Marketplace categories; empty = every category. */
        public array $categoryIds = [],
    ) {}

    /** @param  array<string, mixed>  $input  Already validated by the screen's rules(). */
    public static function fromArray(array $input): self
    {
        $description = trim((string) ($input['description'] ?? ''));

        return new self(
            name: trim((string) $input['name']),
            description: $description === '' ? null : $description,
            price: Money::fromRupees($input['price_rupees'] ?? 0),
            durationMonths: (int) ($input['duration_months'] ?? 1),
            categoryIds: array_values(array_filter(array_map('intval', (array) ($input['category_ids'] ?? [])))),
            isActive: (bool) ($input['is_active'] ?? true),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'price_paise' => $this->price->toPaise(),
            'duration_months' => $this->durationMonths,
            // Kept in step for history screens that still read days (30 per month).
            'duration_days' => $this->durationMonths * 30,
            'is_active' => $this->isActive,
        ];
    }
}
