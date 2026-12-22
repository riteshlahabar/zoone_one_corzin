<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Engagement\FavouriteStoreAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\ItemKind;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\Session\Session;
use Throwable;

/**
 * The step after every storefront sign-in (password, new account, email code):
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
        private readonly CartRepositoryContract $carts,
        private readonly PendingWishlistSave $saves,
        private readonly SaveToWishlistAction $saveToWishlist,
        private readonly PendingFavouriteStore $stores,
        private readonly SellerRepositoryContract $sellers,
        private readonly FavouriteStoreAction $favouriteStore,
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
        $refusal = match (true) {
            $purchase['expired'] => "Signing in took a while, so {$item->name} was not added. Please add it again.",
            $option === null => "Please choose an available option of {$item->name}.",
            default => $this->add($customer, $option, $purchase['quantity']),
        };

        if ($refusal !== null) {
            $this->tell($refusal, failed: true, option: $option);

            return $item->publicUrl();
        }

        if ($purchase['buy']) {
            return $this->buyNowUrl($customer, $option);
        }

        $this->tell($item->hasVariants()
            ? "{$item->name} ({$option->unit_label}) is in your basket."
            : "{$item->name} is in your basket.", option: $option);

        return $back;
    }

    /** Buy Now orders just this item's line; the rest of the cart and its ticks stay. */
    private function buyNowUrl(User $customer, Item $option): string
    {
        $cart = $this->carts->findForStore((int) $customer->id, (int) $option->seller_id);
        $line = $cart === null ? null : $this->carts->findLine($cart, (int) $option->id);

        return route('customer.checkout', ['buy' => $line?->id]);
    }

    /** The heart a guest tapped on a product card: saved now, and the page they were on says so. */
    private function saveWaitingItem(User $customer): void
    {
        $itemId = $this->saves->take();

        if ($itemId === null) {
            return;
        }

        $item = $this->items->findForItemPage($itemId);

        if ($item === null || $item->kind === ItemKind::Service) {
            $this->tell('That item is no longer available.', failed: true);

            return;
        }

        $this->saveToWishlist->handle($customer, $item);
        $this->tell("{$item->name} is saved to your wishlist.");
    }

    /**
     * "Add to favourites" a guest tapped on a store: saved now, if the store
     * is still listed. Answers with the page to open.
     */
    private function saveWaitingStore(User $customer, string $back): string
    {
        $sellerId = $this->stores->take();

        if ($sellerId === null) {
            return $back;
        }

        $seller = $this->sellers->findPubliclyListed($sellerId);

        if ($seller === null) {
            $this->tell('That store is no longer available.', failed: true);

            // Its own page is a 404 now.
            return strtok($back, '?') === route('customer.store', ['id' => $sellerId])
                ? route('customer.home')
                : $back;
        }

        $this->favouriteStore->handle($customer, $seller);
        $this->tell("{$seller->store_name} is saved to your favourite stores.");

        return $back;
    }

    /** Only the product itself or one of its own variations; never a substitute. */
    private function option(Item $item, ?int $optionId): ?Item
    {
        return $item->options()->firstWhere('id', $optionId ?? (int) $item->id);
    }

    /** @return string|null why it was refused, or null when it is in the basket */
    private function add(User $customer, Item $option, int $quantity): ?string
    {
        try {
            $this->addToCart->handle($customer, $option, $quantity);
        } catch (CartLineDeniedException $e) {
            return $e->getMessage();
        } catch (Throwable $e) {
            // The sign-in itself worked, so it must not end on an error page.
            report($e);

            return "{$option->name} could not be added to your basket. Please try again.";
        }

        return null;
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
