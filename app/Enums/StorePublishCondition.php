<?php

declare(strict_types=1);

namespace App\Enums;

/** What a store must have before it may be published, in the order it is checked. */
enum StorePublishCondition
{
    case Kyc;
    case Status;
    case Listings;
    case Subscription;
}
