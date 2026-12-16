<?php

declare(strict_types=1);

namespace App\Enums;

/** Where a booking's money stands, whatever its status says. */
enum BookingPaymentState
{
    /** Paid to the provider after the job; nothing is ever collected online. */
    case AfterService;

    /** To be paid online, and no payment has been received. */
    case Unpaid;

    /** Paid online and held. On a stopped booking the refund is still owed. */
    case Paid;

    /** Paid online and sent back. */
    case Refunded;
}
