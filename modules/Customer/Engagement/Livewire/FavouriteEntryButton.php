<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\FavouritePlaceAction;
use App\Actions\Engagement\FavouriteStoreAction;
use App\Actions\Engagement\UnfavouritePlaceAction;
use App\Actions\Engagement\UnfavouriteStoreAction;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\FavouriteStoreRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Shell\SignIn\PendingFavouriteStore;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * The save button of a petrol pump or trader page: a store's (`isPlace` false)
 * or a place's the admin added. It keeps them in Favourite Stores.
 *
 * Same rules as FavouriteStoreButton: locked ids, the store or place re-loaded
 * as publicly listed before it is saved, a guest sent to sign in and back.
 */
final class FavouriteEntryButton extends Component
{
    #[Locked]
    public int $entryId;

    #[Locked]
    public bool $isPlace = false;

    /** The words beside the heart; with none the button is the heart alone. */
    #[Locked]
    public string $label = 'Save';

    #[Locked]
    public string $savedLabel = 'Saved';

    /** The page's own button class. */
    #[Locked]
    public string $class = 'btn light';

    public function render(): View
    {
        return view('customer::engagement.favourite-entry-button', ['saved' => $this->isSaved()]);
    }

    public function toggle(): mixed
    {
        $customer = Auth::user();

        if ($customer === null || $customer->role !== UserRole::Customer) {
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.home'));
            if ($customer === null) {
                app(PendingFavouriteStore::class)->remember($this->entryId, $this->isPlace);
            }

            return $this->redirectRoute('customer.login');
        }

        $saved = $this->isSaved();
        $saved ? $this->remove($customer) : $this->add($customer);
        $this->js($saved ? "notify('Removed from your favourite stores.')" : "notify('Added to your favourite stores.')");

        return null;
    }

    private function add(User $customer): void
    {
        if ($this->isPlace) {
            $place = app(PlaceRepositoryContract::class)->findListed($this->entryId) ?? abort(404);
            app(FavouritePlaceAction::class)->handle($customer, $place);

            return;
        }

        $store = app(SellerRepositoryContract::class)->findPubliclyListed($this->entryId) ?? abort(404);
        app(FavouriteStoreAction::class)->handle($customer, $store);
    }

    private function remove(User $customer): void
    {
        $this->isPlace
            ? app(UnfavouritePlaceAction::class)->handle($customer, $this->entryId)
            : app(UnfavouriteStoreAction::class)->handle($customer, $this->entryId);
    }

    private function isSaved(): bool
    {
        $id = Auth::id();
        $favourites = app(FavouriteStoreRepositoryContract::class);

        return $id !== null && ($this->isPlace
            ? $favourites->hasPlace((int) $id, $this->entryId)
            : $favourites->has((int) $id, $this->entryId));
    }
}
