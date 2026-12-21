<?php

declare(strict_types=1);

namespace App\Enums;

/** What a save of an approved product did with the part that needs ZooneOne's approval. */
enum ChangeOutcome
{
    /** Nothing differs from what customers see. */
    case None;

    /** A new or corrected change is waiting now. */
    case Sent;

    /** The change that was already waiting, unchanged. */
    case Waiting;

    /** Still exactly what ZooneOne refused, so it is not sent again. */
    case Refused;

    /** The earlier change was taken back: the product is as customers see it. */
    case Dropped;
}
