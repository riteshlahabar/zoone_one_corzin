<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Where the job happens — the two cards on the booking form. */
enum ServiceLocation: string
{
    use HasOptions;

    /** The professional visits the customer's address. */
    case AtCustomer = 'at_customer';

    /** The customer visits the provider. */
    case AtProvider = 'at_provider';

    /** Done online: no address, no visit (decision #55). */
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::AtCustomer => 'At my location',
            self::AtProvider => 'At provider location',
            self::Online => 'Online',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::AtCustomer => 'Our professional visits your selected address.',
            self::AtProvider => 'You visit the service provider’s location.',
            self::Online => 'The service is done online. No address is needed.',
        };
    }

    /** "Home service" / "At provider" — the short tag on booking cards. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::AtCustomer => 'At your location',
            self::AtProvider => 'At provider location',
            self::Online => 'Online',
        };
    }
}
