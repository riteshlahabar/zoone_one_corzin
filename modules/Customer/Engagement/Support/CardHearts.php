<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Support;

use App\Enums\UserRole;
use App\Repositories\Contracts\WishlistRepositoryContract;
use Illuminate\Support\Facades\Auth;

/**
 * The hearts on the product cards of one storefront request.
 *
 * Bound `scoped` in CustomerServiceProvider, so a page of any number of cards
 * reads the customer's saved ids once — one query — and a guest costs none.
 * Every card asks isSaved() through customer::engagement.card-heart; no card
 * mounts a component of its own. Toggling goes through
 * Http\Controllers\WishlistHeartController.
 */
final class CardHearts
{
    /** @var array<int, int>|null saved item id => index, loaded on first use */
    private ?array $saved = null;

    public function __construct(private readonly WishlistRepositoryContract $wishlist) {}

    /**
     * Guests see the heart (it asks them to sign in) and so do customers. A
     * seller or admin browsing the storefront has no wishlist, as in the header.
     */
    public function shown(): bool
    {
        $user = Auth::user();

        return $user === null || $user->role === UserRole::Customer;
    }

    public function isSaved(int $itemId): bool
    {
        $user = Auth::user();

        if ($user === null || $user->role !== UserRole::Customer) {
            return false;
        }

        $this->saved ??= array_flip($this->wishlist->savedItemIds((int) $user->id));

        return isset($this->saved[$itemId]);
    }
}
