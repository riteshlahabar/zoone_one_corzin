<?php

declare(strict_types=1);

namespace App\Enums;

/** Whose login a mailed code is for. A code works only for the purpose it was sent for. */
enum EmailOtpPurpose: string
{
    /** Signing in to a customer account. */
    case SignIn = 'sign-in';

    /** Signing in at /seller/login: the owner or a staff user. */
    case SellerSignIn = 'seller-sign-in';

    /**
     * The roles a code of this purpose may sign in. Issuing and checking a code
     * both read this, so it never crosses from customers to sellers or back.
     *
     * @return list<string>
     */
    public function signInRoles(): array
    {
        return match ($this) {
            self::SignIn => [UserRole::Customer->value],
            self::SellerSignIn => UserRole::sellerLogins(),
        };
    }
}
