<?php

declare(strict_types=1);

namespace Modules\Admin\SellingUnit\Livewire;

use App\Enums\SellingUnitUse;
use Closure;

/** Shared by the form and the import. */
final class SellingUnitRules
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => ['required', 'string', 'max:60'],
            // It follows a number, so it starts with a letter: "500 g".
            $prefix.'short_name' => ['bail', 'required', 'string', 'max:20', 'regex:/^\pL[\pL\pM\pN .\/-]*$/uD'],
            $prefix.'used_for' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (SellingUnitUse::fromInput((string) $value) === null) {
                    $fail('Choose Products, Food or Both.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'name.required' => 'Give the unit a name, such as Kilogram.',
            $prefix.'name.max' => 'Keep the name to 60 characters or fewer.',
            $prefix.'short_name.required' => 'Give the short name customers read after the quantity, such as kg.',
            $prefix.'short_name.max' => 'Keep the short name to 20 characters or fewer.',
            $prefix.'short_name.regex' => 'Start the short name with a letter, and use only letters, numbers, spaces, dots, hyphens and slashes.',
            $prefix.'used_for.required' => 'Choose who uses this unit: Products, Food or Both.',
        ];
    }
}
