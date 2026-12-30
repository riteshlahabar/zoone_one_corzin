<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use Illuminate\Contracts\Session\Session;

/**
 * The store, or the nearby place the admin added, a guest tapped "Add to
 * favourites" on when sign-in was asked for.
 * Kept in the server session only, one at a time, for a short while, and read
 * once. It proves nothing: ContinueAfterSignIn loads it again first.
 */
final class PendingFavouriteStore
{
    private const KEY = 'customer.pending_favourite_store';

    private const MINUTES = 45;

    public function __construct(private readonly Session $session) {}

    /** Call after ReturnAfterSignIn, which clears any older errand. */
    public function remember(int $id, bool $isPlace = false): void
    {
        $this->session->put(self::KEY, [
            'id' => $id,
            'place' => $isPlace,
            'until' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    /**
     * What still waits to be saved, removed as it is read; null when none or too old.
     *
     * @return array{id: int, isPlace: bool}|null
     */
    public function take(): ?array
    {
        $save = $this->session->pull(self::KEY);

        return $save === null || ! isset($save['id']) || $save['until'] < now()->getTimestamp() ? null
            : ['id' => (int) $save['id'], 'isPlace' => (bool) $save['place']];
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
