<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Actions\Cart\AddToCartAction;
use App\Enums\UserRole;
use App\Exceptions\CartLineDeniedException;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/** The Add to Cart button of customer::catalog.listing-card, for every screen that shows the card. */
trait AddsListedItemToBasket
{
    /**
     * Put one unit of a listed item in the basket.
     *
     * QUANTITY ONLY crosses this boundary: the id is re-read through the
     * publicly-listed lookup so a tampered `wire:click` cannot reach a draft or
     * a suspended store's row, and AddToCartAction takes the price from the
     * catalog itself. The screen never sends a price or a line total.
     */
    public function addToCart(int $itemId): void
    {
        $customer = Auth::user();

        if ($customer === null || $customer->role !== UserRole::Customer || ! $customer->canSignIn()) {
            // The listing is public but the basket is not, so send them to the
            // storefront's own sign-in, which adds it and brings them back here.
            app(ReturnAfterSignIn::class)->rememberThisPage($this->signInReturnUrl());
            app(PendingPurchase::class)->remember($itemId, null, 1, buyNow: false);

            $this->redirectRoute('customer.login', navigate: false);

            return;
        }

        $item = app(ItemRepositoryContract::class)->findPubliclyListed($itemId);

        if ($item === null) {
            $this->notice('That item is no longer available.');

            return;
        }

        // Only its variations sell, so the customer picks one on its page first.
        if ($item->isVariable()) {
            $this->redirect($item->publicUrl(), navigate: true);

            return;
        }

        try {
            app(AddToCartAction::class)->handle($customer, $item, 1);
        } catch (CartLineDeniedException $e) {
            // The exception message is already written for a customer to read.
            $this->notice($e->getMessage());

            return;
        }

        $this->dispatch('cart-changed');
        $this->notice($item->name.' is in your basket.');
    }

    /**
     * For a browser that does not name its page. A page URL, never
     * url()->current(): a button press arrives on Livewire's own update URL.
     */
    abstract protected function signInReturnUrl(): string;

    /** The shared toast in the shell, driven from chrome.js by the page script. */
    private function notice(string $message): void
    {
        $this->dispatch('catalog-notice', message: $message);
    }
}
