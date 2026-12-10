<?php

declare(strict_types=1);

namespace App\Actions\Coupon\Data;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Support\IstDate;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * A coupon as the seller typed it, already validated, converted to the
 * domain's units: rupees to paise, IST date-times to the IST clock the
 * columns hold, the code upper-cased. Only the fields of the chosen type are
 * kept — a flat coupon carries no percentage, and the reverse.
 */
final readonly class CouponData
{
    public function __construct(
        public string $code,
        public string $title,
        public CouponType $type,
        public CouponAppliesTo $appliesTo,
        public ?int $percentOff,
        public ?int $maxDiscountPaise,
        public ?int $flatOffPaise,
        public int $minOrderPaise,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public ?int $usageLimit,
        public int $perCustomerLimit,
        public bool $firstOrderOnly,
        public bool $isActive,
    ) {}

    /** @param  array<string, mixed>  $input  form or import row keys */
    public static function fromArray(array $input): self
    {
        $type = CouponType::from((string) $input['type']);
        $percent = $type === CouponType::Percent;

        return new self(
            code: strtoupper(trim((string) $input['code'])),
            title: trim((string) $input['title']),
            type: $type,
            appliesTo: CouponAppliesTo::tryFrom(strtolower(trim((string) ($input['applies_to'] ?? '')))) ?? CouponAppliesTo::Both,
            percentOff: $percent ? (int) $input['percent_off'] : null,
            maxDiscountPaise: $percent ? self::paise($input['max_discount_rupees'] ?? null) : null,
            flatOffPaise: $percent ? null : self::paise($input['flat_off_rupees'] ?? null),
            minOrderPaise: self::paise($input['min_order_rupees'] ?? null) ?? 0,
            startsAt: IstDate::parse((string) $input['starts_at']),
            endsAt: IstDate::parse((string) $input['ends_at']),
            usageLimit: self::optionalInt($input['usage_limit'] ?? null),
            perCustomerLimit: self::optionalInt($input['per_customer_limit'] ?? null) ?? 1,
            firstOrderOnly: self::flag($input['first_order_only'] ?? false),
            isActive: self::flag($input['is_active'] ?? true),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'code' => $this->code,
            'title' => $this->title,
            'type' => $this->type->value,
            'applies_to' => $this->appliesTo->value,
            'percent_off' => $this->percentOff,
            'max_discount_paise' => $this->maxDiscountPaise,
            'flat_off_paise' => $this->flatOffPaise,
            'min_order_paise' => $this->minOrderPaise,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'usage_limit' => $this->usageLimit,
            'per_customer_limit' => $this->perCustomerLimit,
            'first_order_only' => $this->firstOrderOnly,
            'is_active' => $this->isActive,
        ];
    }

    private static function paise(mixed $rupees): ?int
    {
        return $rupees === null || trim((string) $rupees) === '' ? null : Money::fromRupees((string) $rupees)->toPaise();
    }

    private static function optionalInt(mixed $value): ?int
    {
        return $value === null || trim((string) $value) === '' ? null : (int) $value;
    }

    private static function flag(mixed $value): bool
    {
        return is_bool($value) ? $value : in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true', 'on'], true);
    }
}
