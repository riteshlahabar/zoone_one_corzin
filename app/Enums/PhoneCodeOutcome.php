<?php

declare(strict_types=1);

namespace App\Enums;

/** What asking for a mobile sign-in code did. Only Sent means a code exists. */
enum PhoneCodeOutcome
{
    /** One active account has the number: a code went on WhatsApp (or by email). */
    case Sent;

    /** No account that may sign in here has the number. One that signs in elsewhere reads the same. */
    case NotRegistered;

    /** The only accounts with the number are switched off. */
    case SwitchedOff;

    /** More than one active account has the number, so a code could not say which to open. */
    case SharedNumber;
}
