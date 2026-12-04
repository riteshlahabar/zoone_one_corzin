<?php

declare(strict_types=1);

namespace App\Livewire\Crud\Config;

enum FilterType: string
{
    case Select = 'select';

    case DateRange = 'date-range';

    case Text = 'text';
}
