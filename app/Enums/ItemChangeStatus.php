<?php

declare(strict_types=1);

namespace App\Enums;

/** Where a change to an approved product stands. An approved one is applied and its row deleted. */
enum ItemChangeStatus: string
{
    case Pending = 'pending';

    /** Refused with a reason. Kept so the seller can correct it and send it again. */
    case Rejected = 'rejected';
}
