<?php

declare(strict_types=1);

namespace App\Banking;

/** How a lookup ended. Unavailable means "could not check": it says nothing about the code. */
enum IfscStatus: string
{
    case Found = 'found';
    case NotFound = 'not_found';
    case Unavailable = 'unavailable';
}
