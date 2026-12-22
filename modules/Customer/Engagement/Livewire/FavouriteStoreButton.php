<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\FavouriteStoreAction;
use App\Actions\Engagement\UnfavouriteStoreAction;
use App\Enums\UserRole;
use App\Repositories\Contracts\FavouriteStoreRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Shell\SignIn\PendingFavouriteStore;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * The heart on a store profile: add to / remove from Favourite Stores.
 *
 * Same rules as WishlistButton — a #[Locked] id, the store re-loaded through
 * findPubliclyListed() before it is favourited, a guest sent to sign in.
 */
final class FavouriteStoreButton extends Component
{
    #[Locked]
    public int $sellerId;

    public function render(): View
    {
        return view('customer::engagement.favourite-store-button', [
            'saved' => $this->isFavourite(),
        ]);
    }

    public function toggle(): mixed
    {
        $customer = Auth::user();

        if ($customer === null || $customer->role !== UserRole::Customer) {
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.store', ['id' => $this->sellerId]));
            if ($customer === null) {
                // Saved after sign-in by ContinueAfterSignIn, like the wishlist button.
                app(PendingFavouriteStore::class)->remember($this->sellerId);
            }

            return $this->redirectRoute('customer.login');
        }

        if ($this->isFavourite()) {
            app(UnfavouriteStoreAction::class)->handle($customer, $this->sellerId);
            $this->js("notify('Removed from your favourite stores.')");

            return null;
        }

        $seller = app(SellerRepositoryContract::class)->findPubliclyListed($this->sellerId);
        abort_if($seller === null, 404);

        app(FavouriteStoreAction::class)->handle($customer, $seller);
        $this->js("notify('Added to your favourite stores.')");

        return null;
    }

    private function isFavourite(): bool
    {
        $id = Auth::id();

        return $id !== null
            && app(FavouriteStoreRepositoryContract::class)->has((int) $id, $this->sellerId);
    }
}
