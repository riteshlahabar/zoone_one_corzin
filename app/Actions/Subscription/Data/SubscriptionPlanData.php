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
        public int $durationDays,
        public bool $isActive,
    ) {}

    /** @param  array<string, mixed>  $input  Already validated by the screen's rules(). */
    public static function fromArray(array $input): self
    {
        $description = trim((string) ($input['description'] ?? ''));

        return new self(
            name: trim((string) $input['name']),
            description: $description === '' ? null : $description,
            price: Money::fromRupees($input['price_rupees'] ?? 0),
            durationDays: (int) $input['duration_days'],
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
            'duration_days' => $this->durationDays,
            'is_active' => $this->isActive,
        ];
    }
}
