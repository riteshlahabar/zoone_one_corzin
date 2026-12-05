<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

enum FieldType: string
{
    case Text = 'text';

    case Email = 'email';

    /** Never rendered with a value: a password input is write-only. */
    case Password = 'password';

    case Number = 'number';

    /** Typed in rupees, stored as integer paise. */
    case Money = 'money';

    case Select = 'select';

    case MultiSelect = 'multi-select';

    case Textarea = 'textarea';

    case Checkbox = 'checkbox';

    case Date = 'date';

    case Time = 'time';

    case Colour = 'colour';

    case File = 'file';

    /** Rendered by a per-screen Blade partial. */
    case View = 'view';

    /** HTML input type for the plain input types. */
    public function inputType(): string
    {
        return match ($this) {
            self::Email => 'email',
            self::Password => 'password',
            self::Number, self::Money => 'number',
            self::Date => 'date',
            self::Time => 'time',
            self::Colour => 'color',
            self::File => 'file',
            default => 'text',
        };
    }
}
