<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Enums\CouponType;
use App\Support\IstDate;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\Rule;

/**
 * Plan coupon rules and messages, shared by the form and the import. The form
 * posts days from a date input (Y-m-d); an import row uses dd/mm/yyyy.
 */
final class PlanCouponRules
{
    public const FORM_DATE = 'Y-m-d';

    public const IMPORT_DATE = IstDate::DATE;

    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = '', string $dateFormat = self::FORM_DATE): array
    {
        $type = $prefix.'type';

        return [
            $prefix.'code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{4,20}$/'],
            $prefix.'title' => ['required', 'string', 'max:80'],
            $type => ['required', 'in:'.implode(',', CouponType::values())],
            $prefix.'percent_off' => ['nullable', "required_if:{$type},percent", 'integer', 'between:1,100'],
            $prefix.'max_discount_rupees' => ['nullable', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999'],
            $prefix.'flat_off_rupees' => ['nullable', "required_if:{$type},flat", 'numeric', 'decimal:0,2', 'min:1', 'max:9999999'],
            $prefix.'starts_on' => ['nullable', "date_format:{$dateFormat}"],
            $prefix.'ends_on' => ['nullable', "date_format:{$dateFormat}", self::notBeforeStart($prefix)],
            $prefix.'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            $prefix.'per_seller_limit' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** A blank start has nothing to compare the end with. */
    private static function notBeforeStart(string $prefix): ConditionalRules
    {
        return Rule::when(
            fn (mixed $input): bool => filled(data_get($input->toArray(), $prefix.'starts_on')),
            "after_or_equal:{$prefix}starts_on",
        );
    }

    /** @return array<string, string> */
    public static function messages(string $p = ''): array
    {
        return [
            "{$p}code.required" => 'Enter the code sellers will type, such as PLAN50.',
            "{$p}code.regex" => 'Use 4 to 20 letters and digits only, no spaces, such as PLAN50.',
            "{$p}code.unique" => 'Another plan coupon already has this code.',
            "{$p}title.required" => 'Give the coupon a short title, such as "Launch offer for new stores".',
            "{$p}title.max" => 'Keep the title under 80 characters.',
            "{$p}type.required" => 'Choose percent off or flat ₹ off.',
            "{$p}type.in" => 'The type must be percent or flat.',
            "{$p}percent_off.required_if" => 'Enter the percentage off, from 1 to 100.',
            "{$p}percent_off.integer" => 'The percentage must be a whole number, such as 15.',
            "{$p}percent_off.between" => 'The percentage must be between 1 and 100.',
            "{$p}max_discount_rupees.numeric" => 'The maximum discount must be an amount in rupees, or blank for none.',
            "{$p}max_discount_rupees.decimal" => 'The maximum discount can have at most 2 decimal places.',
            "{$p}max_discount_rupees.min" => 'The maximum discount must be at least ₹1.',
            "{$p}max_discount_rupees.max" => 'That maximum discount is higher than a plan can cost.',
            "{$p}flat_off_rupees.required_if" => 'Enter the rupees off, such as 200.',
            "{$p}flat_off_rupees.numeric" => 'The amount off must be in rupees, such as 200.',
            "{$p}flat_off_rupees.decimal" => 'The amount off can have at most 2 decimal places.',
            "{$p}flat_off_rupees.min" => 'The amount off must be at least ₹1.',
            "{$p}flat_off_rupees.max" => 'That amount is higher than a plan can cost.',
            "{$p}plan_scope.required" => 'Choose all plans or chosen plans.',
            "{$p}plan_scope.in" => 'Choose all plans or chosen plans.',
            "{$p}plan_ids.required" => 'Choose at least one plan, or make the coupon valid for all plans.',
            "{$p}plan_ids.*.exists" => 'Choose plans from the list.',
            "{$p}starts_on.date_format" => 'Enter the start date as dd/mm/yyyy, or leave it blank.',
            "{$p}ends_on.date_format" => 'Enter the end date as dd/mm/yyyy, or leave it blank.',
            "{$p}ends_on.after_or_equal" => 'The end date cannot be before the start date.',
            "{$p}usage_limit.integer" => 'The total usage limit must be a whole number, or blank for unlimited.',
            "{$p}usage_limit.min" => 'The total usage limit must be at least 1, or blank for unlimited.',
            "{$p}usage_limit.max" => 'The total usage limit cannot be more than 10,00,000.',
            "{$p}per_seller_limit.required" => 'Enter how many times one seller may use it, such as 1.',
            "{$p}per_seller_limit.integer" => 'The per-seller limit must be a whole number.',
            "{$p}per_seller_limit.min" => 'Each seller must be allowed at least 1 use.',
            "{$p}per_seller_limit.max" => 'The per-seller limit cannot be more than 100.',
        ];
    }
}
