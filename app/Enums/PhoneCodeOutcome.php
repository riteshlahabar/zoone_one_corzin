<?php

declare(strict_types=1);

namespace App\Enums;

/** What asking for a mobile sign-in code did. Only Sent means a code exists. */
enum PhoneCodeOutcome
{
    /** One active customer has the number: a code went on WhatsApp (or by email). */
    case Sent;

    /** No customer has the number. A seller's or admin's number reads the same. */
    case NotRegistered;

    /** The only customers with the number are switched off. */
    case SwitchedOff;

    /** More than one active customer has the number, so a code could not say which to open. */
    case SharedNumber;
}
