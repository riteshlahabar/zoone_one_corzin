<?php

declare(strict_types=1);

namespace App\Enums;

/** What a mobile code is for. A code works only for the purpose it was sent for. */
enum PhoneOtpPurpose: string
{
    /** Signing in to an account that has the number. */
    case SignIn = 'sign-in';

    /** Creating an account with the number; no account exists yet. */
    case Register = 'register';

    /** Opening a seller account at /seller/register; no account exists yet. */
    case SellerRegister = 'seller-register';
}
