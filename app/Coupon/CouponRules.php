<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Support\IstDate;

/**
 * Coupon rules and messages, shared by the seller and admin forms and the import. The form
 * posts date-times from a datetime-local input (Y-m-d\TH:i); an import row
 * uses the display format, dd/mm/yyyy hh:mm AM/PM, which is also what export writes.
 */
final class CouponRules
{
    public const FORM_DATE_TIME = 'Y-m-d\TH:i';

    public const IMPORT_DATE_TIME = IstDate::DATE_TIME;

    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = '', string $dateFormat = self::FORM_DATE_TIME): array
    {
        $type = $prefix.'type';

        return [
            $prefix.'code' => ['required', 'string', 'regex:/^[A-Z0-9]{4,20}$/'],
            $prefix.'title' => ['required', 'string', 'max:80'],
            $type => ['required', 'in:'.implode(',', CouponType::values())],
            $prefix.'applies_to' => ['required', 'in:'.implode(',', CouponAppliesTo::values())],
            $prefix.'percent_off' => ['nullable', "required_if:{$type},percent", 'integer', 'between:1,90'],
            $prefix.'max_discount_rupees' => ['nullable', "required_if:{$type},percent", 'numeric', 'min:1', 'max:100000'],
            $prefix.'flat_off_rupees' => ['nullable', "required_if:{$type},flat", 'numeric', 'min:1', 'max:100000'],
            $prefix.'min_order_rupees' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            $prefix.'starts_at' => ['required', "date_format:{$dateFormat}"],
            $prefix.'ends_at' => ['required', "date_format:{$dateFormat}", "after:{$prefix}starts_at"],
            $prefix.'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            $prefix.'per_customer_limit' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        $p = $prefix;

        return [
            "{$p}code.required" => 'Enter the coupon code customers will type, e.g. SAVE50.',
            "{$p}code.regex" => 'The coupon code must be 4 to 20 capital letters and digits, no spaces, e.g. DIWALI20.',
            "{$p}code.unique" => 'Your store already uses this coupon code. Choose another one.',
            "{$p}title.required" => 'Give the offer a short title customers will see, e.g. "₹50 off your first order".',
            "{$p}title.max" => 'Keep the title under 80 characters.',
            "{$p}type.required" => 'Choose percent off or flat ₹ off.',
            "{$p}type.in" => 'The type must be percent or flat.',
            "{$p}applies_to.required" => 'Choose what the coupon applies to: products, services or both.',
            "{$p}applies_to.in" => 'Applies to must be products, services or both.',
            "{$p}percent_off.required_if" => 'Enter the percentage off, from 1 to 90.',
            "{$p}percent_off.integer" => 'The percentage must be a whole number, e.g. 15.',
            "{$p}percent_off.between" => 'The percentage must be between 1 and 90.',
            "{$p}max_discount_rupees.required_if" => 'A percent coupon needs a maximum discount in rupees, e.g. 100.',
            "{$p}max_discount_rupees.numeric" => 'The maximum discount must be an amount in rupees.',
            "{$p}max_discount_rupees.min" => 'The maximum discount must be at least ₹1.',
            "{$p}max_discount_rupees.max" => 'The maximum discount cannot be more than ₹1,00,000.',
            "{$p}flat_off_rupees.required_if" => 'Enter the rupees off, e.g. 50.',
            "{$p}flat_off_rupees.numeric" => 'The amount off must be in rupees, e.g. 50.',
            "{$p}flat_off_rupees.min" => 'The amount off must be at least ₹1.',
            "{$p}flat_off_rupees.max" => 'The amount off cannot be more than ₹1,00,000.',
            "{$p}min_order_rupees.numeric" => 'The minimum order must be an amount in rupees, or blank for none.',
            "{$p}min_order_rupees.min" => 'The minimum order cannot be negative.',
            "{$p}min_order_rupees.max" => 'The minimum order cannot be more than ₹10,00,000.',
            "{$p}starts_at.required" => 'Choose when the coupon starts (IST).',
            "{$p}starts_at.date_format" => 'Enter the start as a date and time, dd/mm/yyyy hh:mm AM/PM.',
            "{$p}ends_at.required" => 'Choose when the coupon ends (IST).',
            "{$p}ends_at.date_format" => 'Enter the end as a date and time, dd/mm/yyyy hh:mm AM/PM.',
            "{$p}ends_at.after" => 'The end must be after the start.',
            "{$p}usage_limit.integer" => 'The total usage limit must be a whole number, or blank for unlimited.',
            "{$p}usage_limit.min" => 'The total usage limit must be at least 1, or blank for unlimited.',
            "{$p}usage_limit.max" => 'The total usage limit cannot be more than 10,00,000.',
            "{$p}per_customer_limit.required" => 'Enter how many times one customer may use it, e.g. 1.',
            "{$p}per_customer_limit.integer" => 'The per-customer limit must be a whole number.',
            "{$p}per_customer_limit.min" => 'Each customer must be allowed at least 1 use.',
            "{$p}per_customer_limit.max" => 'The per-customer limit cannot be more than 100.',
        ];
    }
}
