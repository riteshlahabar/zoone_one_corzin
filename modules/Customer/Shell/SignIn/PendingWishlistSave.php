<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;

/**
 * The product or service a guest tapped the heart on when sign-in was asked
 * for. Kept in the server session only, one at a time, for a short while, and
 * read once. It proves nothing: ContinueAfterSignIn loads the item again
 * before saving.
 */
final class PendingWishlistSave
{
    private const KEY = 'customer.pending_wishlist_save';

    private const MINUTES = 45;

    public function __construct(private readonly Session $session) {}

    /** Call after ReturnAfterSignIn, which clears any older errand. */
    public function remember(int $itemId): void
    {
        $this->session->put(self::KEY, [
            'item' => $itemId,
            'until' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    /** The item id still waiting to be saved, removed as it is read; null when none or too old. */
    public function take(): ?int
    {
        $save = $this->session->pull(self::KEY);

        return $save === null || $save['until'] < now()->getTimestamp() ? null : (int) $save['item'];
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
