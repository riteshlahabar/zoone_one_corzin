<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Livewire\Concerns;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\TakeOneFromCartAction;
use App\Enums\UserRole;
use App\Exceptions\CartLineDeniedException;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Cart\Support\BuyNow;
use Modules\Customer\Shell\Livewire\CartLink;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * Add, −, + and Buy Now on product cards (customer::cart.card-button), for
 * every screen that shows them: the home page's strip, /c/{category}, /search,
 * /stores/{id}, the strips under an item, My Wishlist and Recently Viewed.
 *
 * ONLY AN ITEM ID crosses this boundary. How many are in the cart, the price,
 * the stock and the limits are the server's, so nothing a browser sends can
 * change them. The screen passes cardQuantities() to its view as `inCart` and
 * includes customer::shell.notify-script for the messages.
 */
trait AddsFromCards
{
    /**
     * Back and Forward can bring the cards back with old numbers, for example
     * after a change on /cart. chrome.js then sends `cart-changed` to the
     * page, and the cards are counted again. A guest has no cart to count.
     *
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        return Auth::user()?->role === UserRole::Customer ? ['cart-changed' => '$refresh'] : [];
    }

    /** One more of an item: Add, and + when it is already in the cart. */
    public function addToCart(int $itemId): void
    {
        $customer = $this->shopper();

        if ($customer === null) {
            // The cards are public but the basket is not, so send them to the
            // storefront's own sign-in, which adds it and brings them back here.
            $this->askToSignIn();
            app(PendingPurchase::class)->remember($itemId, null, 1, buyNow: false);

            return;
        }

        $item = $this->itemForSale($itemId);

        if ($item === null) {
            return;
        }

        try {
            $cart = app(AddToCartAction::class)->handle($customer, $item, 1);
        } catch (CartLineDeniedException $e) {
            // The exception message is already written for a customer to read.
            $this->notice($e->getMessage());

            return;
        }

        // The first one is a new line. After that the number on the card says it.
        if ($cart->lines->firstWhere('item_id', $item->id)?->quantity === 1) {
            $this->recountHeader();
            $this->notice($item->name.' is in your basket.');
        }
    }

    /**
     * Checkout for this item alone. What is in the cart already is bought as
     * it is, so a second tap adds nothing; the rest of the cart stays.
     */
    public function buyNow(int $itemId): void
    {
        $customer = $this->shopper();

        if ($customer === null) {
            $this->askToSignIn();
            // No quantity: that is up to the cart they turn out to have.
            app(PendingPurchase::class)->remember($itemId, null, null, buyNow: true);

            return;
        }

        $item = $this->itemForSale($itemId);

        if ($item === null) {
            return;
        }

        try {
            $checkout = app(BuyNow::class)->checkoutUrl($customer, $item, null);
        } catch (CartLineDeniedException $e) {
            $this->notice($e->getMessage());

            return;
        }

        $this->redirect($checkout, navigate: false);
    }

    /** The −. The action finds the line in this customer's own baskets, or not at all. */
    public function takeOneOut(int $itemId): void
    {
        $customer = $this->shopper();

        // Signed out since the page was opened.
        if ($customer === null) {
            $this->askToSignIn();

            return;
        }

        $result = app(TakeOneFromCartAction::class)->handle($customer, $itemId);

        if ($result['left'] === 0) {
            $this->recountHeader();
        }

        if ($result['message'] !== null) {
            $this->notice($result['message']);
        }
    }

    /**
     * For a browser that does not name its page. A page URL, never
     * url()->current(): a button press arrives on Livewire's own update URL.
     */
    abstract protected function signInReturnUrl(): string;

    /**
     * How many of each item are in the cart: one query for the whole page of
     * cards, and none for a guest.
     *
     * @return array<int, int> item id => quantity
     */
    private function cardQuantities(): array
    {
        $customer = $this->shopper();

        return $customer === null
            ? []
            : app(CartRepositoryContract::class)->quantitiesForCustomer((int) $customer->id);
    }

    /**
     * The item, or null with the customer told or sent on. The id is re-read
     * through the publicly-listed lookup, so a tampered click cannot reach a
     * draft, a paused item or a suspended store's row.
     */
    private function itemForSale(int $itemId): ?Item
    {
        $item = app(ItemRepositoryContract::class)->findPubliclyListed($itemId);

        if ($item === null) {
            $this->notice('That item is no longer available.');

            return null;
        }

        // Only its variations sell, so the customer picks one on its page first.
        if ($item->isVariable()) {
            $this->redirect($item->publicUrl(), navigate: true);

            return null;
        }

        return $item;
    }

    /** A seller or admin browsing the storefront has no basket, so counts as a guest. */
    private function shopper(): ?User
    {
        $user = Auth::user();

        return $user instanceof User && $user->role === UserRole::Customer && $user->canSignIn() ? $user : null;
    }

    /** Before PendingPurchase, never after: this clears an older purchase. */
    private function askToSignIn(): void
    {
        app(ReturnAfterSignIn::class)->rememberThisPage($this->signInReturnUrl());

        $this->redirectRoute('customer.login', navigate: false);
    }

    /** Sent to the header alone: this screen listens too, and has its new numbers already. */
    private function recountHeader(): void
    {
        $this->dispatch('cart-changed')->to(CartLink::class);
    }

    /** The shell's shared toast, handed over by shell/notify-script. */
    private function notice(string $message): void
    {
        $this->dispatch('cart-notify', message: $message);
    }
}
