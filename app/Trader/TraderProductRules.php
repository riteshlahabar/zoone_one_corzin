<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\ProduceGrade;
use App\Enums\TradeStock;
use App\Enums\TradeUnit;
use App\Support\Money;
use Closure;

/**
 * What a trader's product may hold, one message per field and rule. Shared by
 * the seller's form and its import, and by the admin's place form. The Action
 * checks the price again.
 */
final class TraderProductRules
{
    public const NAME = 120;

    public const SIZE_VARIETY = 60;

    public const MIN_PRICE_PAISE = 1;

    public const MAX_PRICE_PAISE = 9_999_999_999;

    /** An export writes ₹1,000.00, so the import reads that too. */
    private const PRICE = 'regex:/^(₹\s?)?\d[\d,]{0,11}(\.\d{1,2})?$/uD';

    /**
     * @param  string  $prefix  such as "form." or "form.products.*."
     * @return array<string, list<mixed>>
     */
    public static function rules(string $prefix = ''): array
    {
        $priced = 'exclude_if:'.$prefix.'ask_price,true';

        return [
            $prefix.'name' => ['required', 'string', 'max:'.self::NAME],
            $prefix.'size_variety' => ['nullable', 'string', 'max:'.self::SIZE_VARIETY],
            $prefix.'grade' => ['required', 'in:'.implode(',', array_keys(ProduceGrade::options()))],
            $prefix.'ask_price' => ['boolean'],
            $prefix.'price_from' => [$priced, 'bail', 'required', self::PRICE, self::inRange(...)],
            $prefix.'price_to' => [$priced, 'bail', 'nullable', self::PRICE, self::inRange(...), self::notBelow()],
            $prefix.'price_unit' => [$priced, 'required', 'in:'.implode(',', array_keys(TradeUnit::options()))],
            $prefix.'stock' => ['required', 'in:'.implode(',', array_keys(TradeStock::options()))],
            $prefix.'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        $price = 'Enter the price in rupees with at most 2 decimals, such as 20 or 22.50.';

        return [
            $prefix.'name.required' => 'Enter the product name, such as Red Onion.',
            $prefix.'name.max' => 'Keep the product name to '.self::NAME.' characters.',
            $prefix.'size_variety.max' => 'Keep the size or variety to '.self::SIZE_VARIETY.' characters.',
            $prefix.'grade.required' => 'Choose the grade.',
            $prefix.'grade.in' => 'Choose Premium or Standard.',
            $prefix.'price_from.required' => 'Enter the price from, or choose "Ask for price".',
            $prefix.'price_from.regex' => $price,
            $prefix.'price_to.regex' => $price,
            $prefix.'price_unit.required' => 'Choose kg or quintal.',
            $prefix.'price_unit.in' => 'Choose kg or quintal.',
            $prefix.'stock.required' => 'Choose the stock.',
            $prefix.'stock.in' => 'Choose Available or Ask for stock.',
        ];
    }

    /** A valid typed price in paise; null for a blank one. */
    public static function paise(mixed $rupees): ?int
    {
        return blank($rupees) ? null : Money::fromRupees((string) $rupees)->toPaise();
    }

    private static function inRange(string $attribute, mixed $value, Closure $fail): void
    {
        $paise = self::paise($value);

        if ($paise < self::MIN_PRICE_PAISE || $paise > self::MAX_PRICE_PAISE) {
            $fail('Enter a price above ₹0, up to '.Money::fromPaise(self::MAX_PRICE_PAISE)->format().'.');
        }
    }

    /** "Price to" against the "Price from" of the same row. */
    private static function notBelow(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail, $validator): void {
            $from = data_get($validator->getData(), substr($attribute, 0, -strlen('price_to')).'price_from');

            if (is_scalar($from) && preg_match(substr(self::PRICE, strlen('regex:')), (string) $from) === 1 && self::paise($value) < self::paise($from)) {
                $fail('Price to cannot be less than price from.');
            }
        };
    }
}
