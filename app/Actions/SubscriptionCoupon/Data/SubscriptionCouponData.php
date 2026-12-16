<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon\Data;

use App\Enums\CouponType;
use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * A plan coupon as the admin typed it, already validated, in the domain's
 * units: rupees to paise, days on the IST calendar, the code upper-cased. Only
 * the fields of the chosen type are kept.
 */
final readonly class SubscriptionCouponData
{
    /** @param  list<int>  $planIds  the chosen plans; empty when it is for every plan */
    public function __construct(
        public string $code,
        public string $title,
        public CouponType $type,
        public ?int $percentOff,
        public ?int $maxDiscountPaise,
        public ?int $flatOffPaise,
        public bool $allPlans,
        public array $planIds,
        public ?CarbonImmutable $startsOn,
        public ?CarbonImmutable $endsOn,
        public ?int $usageLimit,
        public int $perSellerLimit,
        public bool $isActive,
    ) {}

    /** @param  array<string, mixed>  $input  form values, or an import row with its plans and flags resolved */
    public static function fromArray(array $input): self
    {
        $type = CouponType::from((string) $input['type']);
        $percent = $type === CouponType::Percent;
        $allPlans = $input['plan_scope'] === 'all';

        return new self(
            code: strtoupper(trim((string) $input['code'])),
            title: trim((string) $input['title']),
            type: $type,
            percentOff: $percent ? (int) $input['percent_off'] : null,
            maxDiscountPaise: $percent ? self::paise($input['max_discount_rupees'] ?? null) : null,
            flatOffPaise: $percent ? null : self::paise($input['flat_off_rupees'] ?? null),
            allPlans: $allPlans,
            planIds: $allPlans ? [] : array_values(array_map('intval', $input['plan_ids'])),
            startsOn: IstDate::parseDate((string) ($input['starts_on'] ?? '')),
            endsOn: IstDate::parseDate((string) ($input['ends_on'] ?? '')),
            usageLimit: self::blank($input['usage_limit'] ?? null) ? null : (int) $input['usage_limit'],
            perSellerLimit: (int) $input['per_seller_limit'],
            isActive: (bool) $input['is_active'],
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'code' => $this->code,
            'title' => $this->title,
            'type' => $this->type->value,
            'percent_off' => $this->percentOff,
            'max_discount_paise' => $this->maxDiscountPaise,
            'flat_off_paise' => $this->flatOffPaise,
            'applies_to_all_plans' => $this->allPlans,
            'starts_on' => $this->startsOn,
            'ends_on' => $this->endsOn,
            'usage_limit' => $this->usageLimit,
            'per_seller_limit' => $this->perSellerLimit,
            'is_active' => $this->isActive,
        ];
    }

    private static function paise(mixed $rupees): ?int
    {
        return self::blank($rupees) ? null : Money::fromRupees((string) $rupees)->toPaise();
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '';
    }
}
