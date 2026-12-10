<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How wide one sales-coverage row reaches. All India is not a level: it is
 * `sellers.covers_all_india`, because it needs no row to match.
 */
enum CoverageLevel: string
{
    case State = 'state';
    case City = 'city';
    case Pincode = 'pincode';
}
