<?php

declare(strict_types=1);

namespace Modules\Customer\Store\Livewire;

use App\Enums\BusinessType;
use App\Lodging\LodgingDoor;
use App\Models\Seller;
use App\Places\TypePages;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\DeliveryText;
use App\TableBooking\TableBookingDoor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Cart\Livewire\Concerns\AddsFromCards;
use Modules\Customer\Shell\PendingCoupon;

/**
 * `/stores/{id}` — one store's public profile and its shelf.
 *
 * `{id}` is one of only two public ids on the storefront, so the lookup goes
 * through SellerRepository::findPubliclyListed(), which returns APPROVED rows
 * only. Anything else is abort(404) — never a record, never a 403 that would
 * confirm the id exists.
 *
 * mount() takes the scalar and resolves it here on purpose: SubstituteBindings
 * runs before the storefront's own middleware, so a model type-hint would load
 * the row before any gate. The store is re-resolved on every render, not only
 * on mount, so a store suspended mid-session stops being readable at once.
 *
 * The design's offers, services and follow affordances are absent. See docs/map/customer-stores.md.
 */
#[Layout('customer::layouts.app')]
final class StoreProfile extends Component
{
    use AddsFromCards;
    use Concerns\AddsServicesFromCards;
    use Concerns\FocusesFirstInvalidField;
    use Concerns\ShowsDeliveryReach;
    use WithPagination;

    public const PER_PAGE = 9;

    public const TABS = ['products' => 'Products', 'reviews' => 'Reviews', 'about' => 'About'];

    public const COMMENTS_PER_PAGE = 5;

    #[Locked]
    public int $storeId = 0;

    public string $tab = 'products';

    /** Narrows the first tab to this store's listings with these words. A lodge has no search box. */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(int $id): void
    {
        $this->storeId = $id;

        // Resolved now so a store that is not publicly listed 404s on arrival.
        $page = TypePages::ownPageOf($this->store());

        // A petrol pump and a market yard trader have a page of their own.
        if ($page !== null) {
            $this->redirect($page);

            return;
        }

        // `?coupon=CODE` from an offer link: applied at this store's basket or booking.
        if (request()->filled('coupon')) {
            app(PendingCoupon::class)->remember($id, request()->query('coupon'));
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:80']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['search.max' => 'Keep the search under 80 characters.'];
    }

    /** A new search starts at page one. */
    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->validateFieldAndFocus('search');
    }

    public function showTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'products';
        $this->resetPage();
        $this->resetPage('comments');
    }

    public function render(): View
    {
        $store = $this->store();
        $items = app(ItemRepositoryContract::class);
        $reviews = app(ReviewRepositoryContract::class);
        $takesTables = app(TableBookingDoor::class)->isOpenAt($store);
        $isLodge = $store->businessType() === BusinessType::Lodging;

        return view('customer::store.profile', [
            'store' => $store,
            'shelf' => $items->publicShelfForSeller($this->storeId, $this->search)->paginate(self::PER_PAGE),
            'shelfCount' => $items->sellableCountForSeller($this->storeId),
            // Only the products tab has cards, and a lodge shows rooms there.
            'inCart' => $this->tab === 'products' && ! $isLodge ? $this->cardQuantities() : [],
            // On every tab: the bar stays while services are added.
            'added' => $isLodge ? null : $this->addedServices(),
            'reach' => $this->deliveryReach($store),
            'rating' => $reviews->ratingForSeller($this->storeId),
            ...($this->tab === 'reviews' ? [
                'shopRating' => $reviews->shopRatingForSeller($this->storeId),
                'comments' => $reviews->shopCommentsForSeller($this->storeId)
                    ->paginate(self::COMMENTS_PER_PAGE, ['*'], 'comments'),
            ] : []),
            'takesOrders' => DeliveryText::appliesTo($store),
            'takesTables' => $takesTables,
            // Dishes of this restaurant ticked in the basket can be ordered with a table.
            'tableWithBasket' => $takesTables && $this->hasTickedDishes(),
            // A lodge shows its room types where another store has its shelf.
            'isLodge' => $isLodge,
            'takesRooms' => $isLodge && app(LodgingDoor::class)->isOpenAt($store),
            'roomTypes' => $isLodge ? app(LodgingRoomTypeRepositoryContract::class)->activeWithRooms($this->storeId) : collect(),
            // The store's own word for its listings: Product, Dish or Service.
            'listingNoun' => ($store->businessType() ?? BusinessType::Product)->listingNoun(),
            'delivers' => DeliveryText::appliesTo($store) && $store->delivery_type->allowsDelivery(),
        ])->title($store->store_name);
    }

    private function hasTickedDishes(): bool
    {
        $cart = Auth::check() ? app(CartRepositoryContract::class)->findForStore((int) Auth::id(), $this->storeId) : null;

        return $cart !== null && $cart->lines()->where('selected', true)->exists();
    }

    /** For guests as well, unlike other card pages: they add services too, so Back must read them again. */
    protected function getListeners(): array
    {
        return ['cart-changed' => '$refresh'];
    }

    /** Where a guest who pressed Add comes back to after signing in. */
    protected function signInReturnUrl(): string
    {
        return route('customer.store', ['id' => $this->storeId]);
    }

    /** Every load re-checks that this store is still publicly listed. */
    private function store(): Seller
    {
        return app(SellerRepositoryContract::class)->findPubliclyListed($this->storeId)
            ?? abort(404);
    }
}
