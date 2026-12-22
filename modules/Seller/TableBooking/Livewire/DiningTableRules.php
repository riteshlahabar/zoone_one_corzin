<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\SaveDiningTableAction;
use App\Enums\DiningArea;
use Closure;

/** Shared by the table form and the import. */
final class DiningTableRules
{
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
        ];
    }

    private static function areaMessage(): string
    {
        return 'Choose the area: '.implode(', ', DiningArea::options()).'.';
    }
}
