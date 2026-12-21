<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

/**
 * How a cell renders. Money and dates are formatted here and nowhere else,
 * so every table in both panels obeys the IST and paise rules automatically.
 */
enum ColumnFormat: string
{
    case Text = 'text';

    case Number = 'number';

    /** Integer paise column rendered through Money::format(). */
    case Money = 'money';

    /** UTC timestamp rendered dd/mm/yyyy in IST. */
    case Date = 'date';

    /** UTC timestamp rendered dd/mm/yyyy hh:mm AM/PM in IST. */
    case DateTime = 'date-time';

    case Boolean = 'boolean';

    /** Value is an enum exposing label() and colour(); rendered as a Cuba badge. */
    case Badge = 'badge';

    /** Rendered by a per-screen Blade partial, for anything bespoke. */
    case View = 'view';
}
