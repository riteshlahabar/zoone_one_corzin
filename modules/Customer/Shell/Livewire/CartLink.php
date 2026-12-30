<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Livewire;

use App\Enums\UserRole;
use App\Repositories\Contracts\CartRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Customer\Service\Support\ShopPicks;

/**
 * The header's cart icon for a signed-in customer, with the number of
 * different items in their cart (2 milk and 1 bread is 2), and of the services
 * they added to book, one each.
 *
 * `cart-changed` is sent by every screen that adds or removes one of them and
 * stays open; it only makes this count again. The event carries nothing and
 * there is no public property: whose cart it is comes from the session alone.
 *
 * Guests, sellers and admins get the same view without a component (header).
 */
#[On('cart-changed')]
final class CartLink extends Component
{
    public function render(): View
    {
        return view('customer::shell.cart-link', ['count' => $this->count()]);
    }

    /** Asked again on every request: the session may have ended since the page opened. */
    private function count(): int
    {
        $user = Auth::user();

        return $user?->role === UserRole::Customer
            ? app(CartRepositoryContract::class)->linesForCustomer((int) $user->id) + app(ShopPicks::class)->countForCustomer()
            : 0;
    }
}
