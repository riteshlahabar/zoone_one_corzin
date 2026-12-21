<?php

declare(strict_types=1);

namespace App\ShopQr;

use App\Models\Seller;

/**
 * The public address a printed shop QR code opens: `/stores/{id}`, by the
 * store's permanent id, so renaming the store never breaks a printed code.
 *
 * Built on config('app.url') and never on route()'s own host: that one follows
 * the address the request came in on, and a code printed from a preview host
 * would be wrong for good.
 */
final class ShopLink
{
    public function url(Seller $store): string
    {
        return rtrim((string) config('app.url'), '/')
            .route('customer.store', ['id' => (int) $store->getKey()], false);
    }

    /** The same address without "https://", short enough to read and type. */
    public function label(Seller $store): string
    {
        return (string) preg_replace('#^https?://#i', '', $this->url($store));
    }
}
