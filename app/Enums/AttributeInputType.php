<?php

declare(strict_types=1);

namespace App\Enums;

/** How a dynamic attribute is entered (point 14). */
enum AttributeInputType: string
{
    case Text = 'text';
    case Number = 'number';
    case Textarea = 'textarea';
    case Dropdown = 'dropdown';
    case MultiSelect = 'multi_select';
    case YesNo = 'yes_no';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Number => 'Number',
            self::Textarea => 'Textarea',
            self::Dropdown => 'Dropdown',
            self::MultiSelect => 'Multiple selection',
            self::YesNo => 'Yes/No',
        };
    }

    /** Dropdown and multiple selection take their values from options. */
    public function hasOptions(): bool
    {
        return $this === self::Dropdown || $this === self::MultiSelect;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
