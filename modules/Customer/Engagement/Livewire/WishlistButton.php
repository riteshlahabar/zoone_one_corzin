<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\RemoveFromWishlistAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\UserRole;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\WishlistRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Shell\SignIn\PendingWishlistSave;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * The heart on an item page: save to / remove from the wishlist.
 *
 * Nested, not routed, so the item page owns nothing about wishlists. The item
 * id is #[Locked] and the item is re-loaded through findForItemPage() on
 * every save, so a tampered id can neither be swapped in the browser nor save
 * a draft or a suspended store's item. A guest is sent to sign in.
 */
final class WishlistButton extends Component
{
    #[Locked]
    public int $itemId;

    public function render(): View
    {
        return view('customer::engagement.wishlist-button', [
            'saved' => $this->isSaved(),
        ]);
    }

    public function toggle(): mixed
    {
        $customer = Auth::user();

        if ($customer === null || $customer->role !== UserRole::Customer) {
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.item', ['id' => $this->itemId]));
            if ($customer === null) {
                // Saved after sign-in by ContinueAfterSignIn, like the card heart.
                app(PendingWishlistSave::class)->remember($this->itemId);
            }

            return $this->redirectRoute('customer.login');
        }

        if ($this->isSaved()) {
            app(RemoveFromWishlistAction::class)->handle($customer, $this->itemId);
            $this->js("notify('Removed from your wishlist.')");

            return null;
        }

        $item = app(ItemRepositoryContract::class)->findForItemPage($this->itemId);
        abort_if($item === null, 404);

        app(SaveToWishlistAction::class)->handle($customer, $item);
        $this->js("notify('Saved to your wishlist.')");

        return null;
    }

    private function isSaved(): bool
    {
        $id = Auth::id();

        return $id !== null
            && app(WishlistRepositoryContract::class)->has((int) $id, $this->itemId);
    }
}
