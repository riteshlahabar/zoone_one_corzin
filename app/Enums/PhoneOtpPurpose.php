<?php

declare(strict_types=1);

namespace App\Enums;

/** What a mobile code is for. A code works only for the purpose it was sent for. */
enum PhoneOtpPurpose: string
{
    /** Signing in to a customer account that has the number. */
    case SignIn = 'sign-in';

    /** Creating an account with the number; no account exists yet. */
    case Register = 'register';

    /** Opening a seller account at /seller/register; no account exists yet. */
    case SellerRegister = 'seller-register';

    /** Signing in at /seller/login: the owner or a staff user with the number. */
    case SellerSignIn = 'seller-sign-in';

    /**
     * The roles a code of this purpose may sign in. Looking the number up and
     * checking the code both read this, so a code never crosses from customers
     * to sellers or back. A sign-up code signs nobody in.
     *
     * @return list<string>
     */
    public function signInRoles(): array
    {
        return match ($this) {
            self::SignIn => [UserRole::Customer->value],
            self::SellerSignIn => UserRole::sellerLogins(),
            self::Register, self::SellerRegister => [],
        };
    }
}
