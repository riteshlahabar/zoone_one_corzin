<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Engagement\CountItemViewAction;
use App\Actions\Engagement\RecordItemViewAction;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\UserRole;
use App\Exceptions\CartLineDeniedException;
use App\Models\CartLine;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\ItemPhotoUrl;
use App\Support\OrderQuantityLimit;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\PendingPurchase;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One publicly listed item: /i/{id}.
 *
 * Three things it deliberately does not do:
 *
 *  - It does not type-hint the model in mount(). SubstituteBindings runs before
 *    any gate on this app, so a bound model would be fetched by id with no
 *    filter at all. The scalar comes in and findForItemPage() resolves it.
 *  - It does not load by id alone. findForItemPage() demands a published,
 *    un-withdrawn row owned by a trading store, so a draft, a rejected item or
 *    a suspended store's catalog is a 404 and never a record. A sold-out item
 *    opens, says so and cannot be bought: AddToCartAction refuses it too.
 *    Re-checked on every render, not only on mount.
 *  - It does not touch a price. Add to cart hands AddToCartAction a quantity
 *    and nothing else; the action reads the price off the item row itself.
 */
#[Layout('customer::layouts.app')]
final class ItemDetail extends Component
{
    use Concerns\BuildsDetailView;
    use Concerns\ChecksDeliveryPincode;
    use Concerns\ChoosesOption;
    use Concerns\FocusesFirstInvalidField;
    use Concerns\ShowsReviews;

    /** @var list<string> */
    public const TABS = ['description', 'specifications', 'reviews', 'delivery'];

    public int $itemId;

    public int $quantity = 1;

    public string $activeTab = 'description';

    /** The last thing that happened, shown inline and as the shell's toast. */
    public string $notice = '';

    public bool $noticeFailed = false;

    public function mount(int $id): void
    {
        $this->itemId = $id;

        // 404 rather than 403: the public web has no business learning that an
        // unpublished item or a suspended store's row exists at all.
        $item = $this->item();
        abort_if($item === null, 404);

        // A service has its own page, where the date and slot are chosen.
        if ($item->kind === ItemKind::Service) {
            $this->redirect($item->publicUrl());

            return;
        }

        $this->recordView($item);
        $this->showSignInNotice();

        // The header's pincode is checked up front, the way a marketplace
        // says "Delivers to …" before anyone asks.
        $chosen = app(CustomerLocation::class)->pincode();

        if ($chosen !== null) {
            $this->pincode = $chosen;
            $this->resolveDeliverability($item->seller);
        }
    }

    /**
     * Only on mount: a Livewire round-trip on this page (a quantity step) is
     * not a fresh view. The view count takes guests too; the account's
     * Recently Viewed screen (lane B) is for signed-in customers only.
     */
    private function recordView(Item $item): void
    {
        $customer = Auth::user();

        app(CountItemViewAction::class)->handle($item, $customer instanceof User ? $customer : null, request());

        if ($customer instanceof User && $customer->role === UserRole::Customer) {
            app(RecordItemViewAction::class)->handle($customer, $item);
        }
    }

    public function render(): View
    {
        $item = $this->itemOrFail();
        $selected = $this->selectedOption($item);

        return view('customer::catalog.detail', [
            'item' => $item,
            'selected' => $selected,
            'soldOut' => ! $item->isOnSale(),
            // Until the customer picks an option the gallery is the product's own.
            'photos' => array_values($photos = $this->photos($item, $this->optionId === null ? null : $selected)),
            'thumbs' => array_map(ItemPhotoUrl::small(...), array_keys($photos)),
            'compareAt' => $this->compareAt($selected),
            'related' => app(ItemRepositoryContract::class)->relatedPubliclyListed($item, 4, app(CustomerLocation::class)->pincode()),
            'storeItems' => $this->moreFromStore($item),
            // The seller's per-order cap when there is one, else the ceiling.
            'maxQuantity' => OrderQuantityLimit::for($selected),
            'orderCap' => $selected->orderCap(),
            ...$this->reviewData($item),
            // "dish" for food, else "product": the Reviews tab's word for this item (its category is loaded).
            'reviewNoun' => mb_strtolower(BusinessType::orderedNoun($item->category?->businessType())),
        ])->layoutData(['title' => $item->name]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartLine::MAX_QUANTITY],
            // One definition of this regex in the app — App\Support\Pincode.
            // A second spelling is a screen that accepts what another refuses.
            'pincode' => ['required', Pincode::RULE],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Please choose how many you want.',
            'quantity.integer' => 'Quantity must be a whole number.',
            'quantity.min' => 'Quantity cannot be lower than 1.',
            'quantity.max' => 'You can order at most '.CartLine::MAX_QUANTITY.' of one item.',
            'pincode.required' => 'Please enter the 6-digit PIN code you want delivery to.',
            'pincode.regex' => Pincode::CUSTOMER_MESSAGE,
        ];
    }

    public function selectTab(string $tab): void
    {
        $this->activeTab = in_array($tab, self::TABS, true) ? $tab : 'description';
    }

    /** The stepper. Clamped here so the buttons can never post a bad quantity. */
    public function step(int $by): void
    {
        $limit = OrderQuantityLimit::for($this->selectedOption($this->itemOrFail()));
        $this->quantity = max(1, min($limit, $this->quantity + $by));
        $this->resetValidation('quantity');
    }

    public function addToCart(): void
    {
        $this->putInBasket(thenCheckout: false);
    }

    public function buyNow(): void
    {
        $this->putInBasket(thenCheckout: true);
    }

    public function checkDelivery(): void
    {
        $item = $this->itemOrFail();

        $this->validateFieldAndFocus('pincode');
        $this->resolveDeliverability($item->seller);
    }

    /**
     * Quantity is the only number that crosses the wire. Everything the basket
     * costs is decided server-side, by the action and then by CartPricer.
     */
    private function putInBasket(bool $thenCheckout): void
    {
        $item = $this->itemOrFail();
        $option = $this->selectedOption($item);
        $customer = $this->signedInCustomer();

        if ($customer === null) {
            // The route is public but the basket is not: the sign-in finishes
            // this purchase, then opens checkout or comes back here.
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.item', ['id' => $this->itemId]));
            app(PendingPurchase::class)->remember(
                $this->itemId,
                $option->is($item) ? null : (int) $option->id,
                $this->quantity,
                $thenCheckout,
            );
            $this->redirectRoute('customer.login', navigate: false);

            return;
        }

        $this->validateFieldAndFocus('quantity');

        try {
            $cart = app(AddToCartAction::class)->handle($customer, $option, $this->quantity);
        } catch (CartLineDeniedException $e) {
            // The message is already written for the customer to read.
            $this->announce($e->getMessage(), failed: true);

            return;
        }

        if ($thenCheckout) {
            // Buy Now orders just this line; the rest of the cart and its ticks stay.
            $line = $cart->lines->firstWhere('item_id', $option->id);
            $this->redirectRoute('customer.checkout', ['buy' => $line?->id], navigate: false);

            return;
        }

        $this->dispatch('cart-changed');
        $this->announce($item->hasVariants()
            ? "{$item->name} ({$option->unit_label}) is in your basket."
            : "{$item->name} is in your basket.");
    }

    /** What became of the purchase a sign-in just finished; the layout toasts it. */
    private function showSignInNotice(): void
    {
        $notice = session(ContinueAfterSignIn::NOTICE);

        if ($notice !== null) {
            $this->notice = $notice['message'];
            $this->noticeFailed = $notice['failed'];
            $this->optionId = $notice['option'];
        }
    }

    private function announce(string $message, bool $failed = false): void
    {
        $this->notice = $message;
        $this->noticeFailed = $failed;
        $this->dispatch('item-notice', message: $message);
    }

    /**
     * The signed-in account, but only when it is a customer who may still sign
     * in. A seller or admin browsing the storefront has no basket of its own,
     * so it is treated as a guest rather than handed one.
     */
    private function signedInCustomer(): ?User
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->role === UserRole::Customer
            && $user->canSignIn()
                ? $user
                : null;
    }

    /** @throws NotFoundHttpException */
    private function itemOrFail(): Item
    {
        $item = $this->item();

        abort_if($item === null, 404);

        return $item;
    }

    /** Through the public gate, every time — never Item::find(). */
    private function item(): ?Item
    {
        return app(ItemRepositoryContract::class)->findForItemPage($this->itemId);
    }
}
