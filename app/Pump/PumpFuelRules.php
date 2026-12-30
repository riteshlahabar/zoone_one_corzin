<?php

declare(strict_types=1);

namespace App\Pump;

use App\Actions\Pump\Data\PumpFuelData;
use App\Actions\Pump\SavePumpFuelAction;
use App\Enums\PumpFuelType;
use App\Support\Money;
use Closure;

/** One fuel price as typed: shared by the seller's form and import and the admin's place form. */
final class PumpFuelRules
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'fuel' => ['bail', 'required', PumpInput::oneOf(PumpFuelType::class)],
            $prefix.'price' => self::price(),
            $prefix.'availability' => ['bail', 'required', PumpInput::saysAvailable()],
        ];
    }

    /** @return list<mixed> */
    public static function price(string $presence = 'required'): array
    {
        // An export writes ₹1,000.00, so the import reads that too.
        return ['bail', $presence, 'regex:/^(₹\s?)?\d[\d,]{0,6}(\.\d{1,2})?$/uD',
            function (string $attribute, mixed $value, Closure $fail): void {
                $paise = self::paise($value);

                if ($paise < SavePumpFuelAction::MIN_PRICE_PAISE || $paise > SavePumpFuelAction::MAX_PRICE_PAISE) {
                    $fail(SavePumpFuelAction::priceRange());
                }
            }];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'fuel.required' => 'Choose the fuel.',
            $prefix.'price.required' => 'Enter the price in rupees, such as 104.21.',
            $prefix.'price.regex' => 'Enter the price in rupees with at most 2 decimals, such as 104.21.',
            $prefix.'availability.required' => 'Choose Available or Not available.',
        ];
    }

    /** @param  array<string, mixed>  $row  checked by rules() */
    public static function data(array $row): PumpFuelData
    {
        return new PumpFuelData(
            fuel: PumpInput::pick(PumpFuelType::class, $row['fuel']) ?? throw new \LogicException('An unchecked fuel.'),
            pricePaise: self::paise($row['price']),
            isAvailable: PumpInput::available($row['availability']) === true,
        );
    }

    private static function paise(mixed $rupees): int
    {
        return Money::fromRupees((string) $rupees)->toPaise();
    }
}
