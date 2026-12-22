<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\SaveDiningTableAction;
use App\Enums\DiningArea;
use App\Support\Money;
use Closure;

/** Shared by the table form and the import. */
final class DiningTableRules
{
    /** The most a table may cost to book, in rupees. */
    public const MAX_CHARGE_RUPEES = 100000;

    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => ['required', 'string', 'max:40'],
            $prefix.'seats' => ['bail', 'required', 'integer', 'between:1,'.SaveDiningTableAction::MAX_SEATS],
            $prefix.'area' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (DiningArea::fromInput((string) $value) === null) {
                    $fail(self::areaMessage());
                }
            }],
            $prefix.'booking_charge_rupees' => ['bail', 'required', 'numeric', 'min:0', 'max:'.self::MAX_CHARGE_RUPEES, 'regex:/^\d+(\.\d{1,2})?$/D',
                function (string $attribute, mixed $value, Closure $fail): void {
                    // Online payment takes ₹1 at the least.
                    if ((float) $value > 0 && (float) $value < 1) {
                        $fail('Enter 0 for a free table, or a charge of ₹1 or more.');
                    }
                }],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'name.required' => 'Enter the table name or number, such as T1.',
            $prefix.'name.max' => 'Keep the name to 40 characters or fewer.',
            $prefix.'seats.required' => 'Enter how many guests the table seats.',
            $prefix.'seats.integer' => 'Seats must be a whole number, such as 4.',
            $prefix.'seats.between' => 'Seats must be between 1 and '.SaveDiningTableAction::MAX_SEATS.'.',
            $prefix.'area.required' => self::areaMessage(),
            $prefix.'booking_charge_rupees.required' => 'Enter the booking charge in rupees, such as 100. Enter 0 for a free table.',
            $prefix.'booking_charge_rupees.numeric' => 'The booking charge must be a number, such as 100.',
            $prefix.'booking_charge_rupees.min' => 'The booking charge cannot be negative. Enter 0 for a free table.',
            $prefix.'booking_charge_rupees.max' => 'The booking charge cannot be more than ₹'.number_format(self::MAX_CHARGE_RUPEES).'.',
            $prefix.'booking_charge_rupees.regex' => 'Enter the booking charge in rupees with at most 2 decimals, such as 100 or 99.50.',
        ];
    }

    /** A valid typed charge in paise. */
    public static function chargePaise(mixed $rupees): int
    {
        return Money::fromRupees((string) $rupees)->toPaise();
    }

    private static function areaMessage(): string
    {
        return 'Choose the area: '.implode(', ', DiningArea::options()).'.';
    }
}
