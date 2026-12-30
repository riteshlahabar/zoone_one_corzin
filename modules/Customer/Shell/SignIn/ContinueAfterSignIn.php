<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Engagement\FavouritePlaceAction;
use App\Actions\Engagement\FavouriteStoreAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\Session\Session;
use Modules\Customer\Cart\Support\BuyNow;
use Modules\Customer\Engagement\Support\SavableItems;
use Throwable;

/**
 * The step after every storefront sign-in (mobile code, email code, new account):
 * finishes the purchase, wishlist save or favourite store the guest had
 * started, if any, or brings back a held service booking (ContinueHeldBooking),
 * and answers with the page to open. Each goes through the same lookup and
 * action as its button, so nothing in the session is trusted.
 */
final class ContinueAfterSignIn
{
    /** Flashed for the next page: the layout shows it, and the product page keeps it. */
    public const NOTICE = 'after_sign_in_notice';

    public function __construct(
        private readonly Session $session,
        private readonly ReturnAfterSignIn $return,
        private readonly PendingPurchase $purchases,
        private readonly ItemRepositoryContract $items,
        private readonly AddToCartAction $addToCart,
        private readonly BuyNow $buyNow,
        private readonly PendingWishlistSave $saves,
        private readonly SavableItems $savable,
        private readonly SaveToWishlistAction $saveToWishlist,
        private readonly PendingFavouriteStore $stores,
        private readonly SellerRepositoryContract $sellers,
        private readonly FavouriteStoreAction $favouriteStore,
        private readonly PlaceRepositoryContract $places,
        private readonly FavouritePlaceAction $favouritePlace,
        private readonly ContinueHeldBooking $heldBooking,
    ) {}

    public function url(User $customer): string
    {
        $back = $this->return->take() ?? route('customer.home');
        $booking = $this->heldBooking->url();

        if ($booking !== null) {
            return $booking;
        }

        $purchase = $this->purchases->take();

        if ($purchase === null) {
            $this->saveWaitingItem($customer);

            return $this->saveWaitingStore($customer, $back);
        }

        $item = $this->items->findForItemPage($purchase['item']);

        if ($item === null) {
            $this->tell('That item is no longer available.', failed: true);

            // Its own page is a 404 now.
            return strtok($back, '?') === route('customer.item', ['id' => $purchase['item']])
                ? route('customer.home')
                : $back;
        }

        $option = $this->option($item, $purchase['option']);

        if ($purchase['expired']) {
            return $this->refuse("Signing in took a while, so {$item->name} was not added. Please add it again.", $item, $option);
        }

        if ($option === null) {
            return $this->refuse("Please choose an available option of {$item->name}.", $item);
        }

        try {
            if ($purchase['buy']) {
                return $this->buyNow->checkoutUrl($customer, $option, $purchase['quantity']);
            }

            $this->addToCart->handle($customer, $option, (int) $purchase['quantity']);
        } catch (CartLineDeniedException $e) {
            return $this->refuse($e->getMessage(), $item, $option);
        } catch (Throwable $e) {
            // The sign-in itself worked, so it must not end on an error page.
            report($e);

            return $this->refuse("{$option->name} could not be added to your basket. Please try again.", $item, $option);
        }

        $this->tell($item->hasVariants()
            ? "{$item->name} ({$option->unit_label}) is in your basket."
            : "{$item->name} is in your basket.", option: $option);

        return $back;
    }

    /** Nothing was added: the item's own page says why. */
    private function refuse(string $reason, Item $item, ?Item $option = null): string
    {
        $this->tell($reason, failed: true, option: $option);

        return $item->publicUrl();
    }

    /** The heart a guest tapped on a card: saved now, and the page they were on says so. */
    private function saveWaitingItem(User $customer): void
    {
        $itemId = $this->saves->take();

        if ($itemId === null) {
            return;
        }

        $item = $this->savable->find($itemId);

        if ($item === null) {
            $this->tell('That item is no longer available.', failed: true);

            return;
        }

        $this->saveToWishlist->handle($customer, $item);
        $this->tell("{$item->name} is saved to your wishlist.");
    }

    /**
     * "Add to favourites" a guest tapped on a store or a nearby place: saved
     * now, if it is still listed. Answers with the page to open.
     */
    private function saveWaitingStore(User $customer, string $back): string
    {
        $waiting = $this->stores->take();

        if ($waiting === null) {
            return $back;
        }

        ['id' => $id, 'isPlace' => $isPlace] = $waiting;
        $found = $isPlace ? $this->places->findListed($id) : $this->sellers->findPubliclyListed($id);

        if ($found === null) {
            $this->tell('That store is no longer available.', failed: true);

            // Its own page, which ends in its id, is a 404 now.
            return str_ends_with((string) strtok($back, '?'), '/'.$id) ? route('customer.home') : $back;
        }

        $isPlace ? $this->favouritePlace->handle($customer, $found) : $this->favouriteStore->handle($customer, $found);
        $this->tell(($isPlace ? $found->name : $found->store_name).' is saved to your favourite stores.');

        return $back;
    }

    /** Only the product itself or one of its own variations; never a substitute. */
    private function option(Item $item, ?int $optionId): ?Item
    {
        return $item->options()->firstWhere('id', $optionId ?? (int) $item->id);
    }

    private function tell(string $message, bool $failed = false, ?Item $option = null): void
    {
        $this->session->flash(self::NOTICE, [
            'message' => $message,
            'failed' => $failed,
            'option' => $option === null ? null : (int) $option->id,
        ]);
    }
}
