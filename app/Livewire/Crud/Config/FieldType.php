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

    /** Text with a small formatting toolbar; the value is HTML and must be cleaned on save. */
    case RichText = 'rich-text';

    case Checkbox = 'checkbox';

    case Date = 'date';

    case Time = 'time';

    /** An IST wall-clock date and time (datetime-local, Y-m-d\TH:i). */
    case DateTime = 'datetime';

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
            self::DateTime => 'datetime-local',
            self::Colour => 'color',
            self::File => 'file',
            default => 'text',
        };
    }
}
