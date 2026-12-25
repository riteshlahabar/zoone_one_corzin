<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Actions\Lodging\SaveRoomTypeAction;
use App\Support\Money;
use Closure;

/** Shared by the room type form and the import. The Action checks again. */
final class RoomTypeRules
{
    public const NAME_LENGTH = 60;

    public const ROOM_LENGTH = 40;

    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'room_type' => ['required', 'string', 'max:'.self::NAME_LENGTH],
            // An export writes ₹1,000.00, so the import reads that too.
            $prefix.'price_per_night_rupees' => ['bail', 'required', 'regex:/^(₹\s?)?\d[\d,]{0,11}(\.\d{1,2})?$/uD',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $paise = self::pricePaise($value);

                    if ($paise < SaveRoomTypeAction::MIN_PRICE_PAISE || $paise > SaveRoomTypeAction::MAX_PRICE_PAISE) {
                        $fail('Enter a price from '.Money::fromPaise(SaveRoomTypeAction::MIN_PRICE_PAISE)->format()
                            .' to '.Money::fromPaise(SaveRoomTypeAction::MAX_PRICE_PAISE)->format().'.');
                    }
                }],
            $prefix.'guests' => ['bail', 'required', 'integer', 'between:1,'.SaveRoomTypeAction::MAX_GUESTS],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        $guests = 'Enter a whole number from 1 to '.SaveRoomTypeAction::MAX_GUESTS.'.';

        return [
            $prefix.'room_type.required' => 'Enter the room type, such as Standard AC Room.',
            $prefix.'room_type.max' => 'Keep the room type to '.self::NAME_LENGTH.' characters or fewer.',
            $prefix.'price_per_night_rupees.required' => 'Enter the price per night in rupees, such as 1000.',
            $prefix.'price_per_night_rupees.regex' => 'Enter the price in rupees with at most 2 decimals, such as 1000 or 1499.50.',
            $prefix.'guests.required' => 'Enter how many guests can stay in one room.',
            $prefix.'guests.integer' => $guests,
            $prefix.'guests.between' => $guests,
        ];
    }

    /** A valid typed price in paise. */
    public static function pricePaise(mixed $rupees): int
    {
        return Money::fromRupees((string) $rupees)->toPaise();
    }
}
