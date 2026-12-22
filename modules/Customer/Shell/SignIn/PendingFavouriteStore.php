<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;

/**
 * The store a guest tapped "Add to favourites" on when sign-in was asked for.
 * Kept in the server session only, one at a time, for a short while, and read
 * once. It proves nothing: ContinueAfterSignIn loads the store again first.
 */
final class PendingFavouriteStore
{
    private const KEY = 'customer.pending_favourite_store';

    private const MINUTES = 45;

    public function __construct(private readonly Session $session) {}

    /** Call after ReturnAfterSignIn, which clears any older errand. */
    public function remember(int $sellerId): void
    {
        $this->session->put(self::KEY, [
            'seller' => $sellerId,
            'until' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    /** The store id still waiting to be saved, removed as it is read; null when none or too old. */
    public function take(): ?int
    {
        $save = $this->session->pull(self::KEY);

        return $save === null || $save['until'] < now()->getTimestamp() ? null : (int) $save['seller'];
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
