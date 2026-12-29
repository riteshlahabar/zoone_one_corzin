<?php

declare(strict_types=1);

namespace App\Enums;

/** What asking for an emailed sign-in code did. Only Sent means a code exists. */
enum EmailCodeOutcome
{
    /** An active account has the address: a code is on its way to it. */
    case Sent;

    /** No account that may sign in here has the address. One that signs in elsewhere reads the same. */
    case NotRegistered;

    /** The account with the address is switched off. */
    case SwitchedOff;
}
