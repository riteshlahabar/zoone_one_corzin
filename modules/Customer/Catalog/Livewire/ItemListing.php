<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire;

use App\Actions\Cart\AddToCartAction;
use App\Enums\UserRole;
use App\Exceptions\CartLineDeniedException;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/c/{category}` — one category's publicly listed shelf.
 *
 * The screen owns no query and no price arithmetic. The category comes from
 * CatalogRepository, the rows from ItemRepository::publicListingQuery() (which
 * is where "a customer may see this" is defined), the basket write from
 * AddToCartAction, and every rupee figure from App\Support\Money.
 *
 * Two deliberate omissions against the design page: it draws a strike-through
 * MRP with a "% OFF" badge and a star rating, and `items` has neither an MRP
 * column nor a rating. Faking them would be invented data, so the card shows
 * the real price and unit instead (CLAUDE.md: no speculative fields).
 */
#[Layout('customer::layouts.app')]
final class ItemListing extends Component
{
    use Concerns\BuildsListingCards;
    use Concerns\FiltersTheListing;
    use Concerns\FocusesFirstInvalidField;
    use ReadsCustomerLocation;
    use WithPagination;

    /** Twelve fills the design's three-across grid exactly four rows deep. */
    private const PER_PAGE = 12;

    /** The slug from the URL. Resolved through the repository, never used as an id. */
    public string $category = '';

    private ?Category $resolved = null;

    public function mount(string $category): void
    {
        $this->category = $category;

        // Resolved here so an unknown or switched-off slug 404s before anything
        // renders. render() resolves again, so it is re-checked on every load
        // rather than only on mount.
        $this->resolvedCategory();
    }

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
            // storefront's own sign-in and bring them back here afterwards.
            session()->put('url.intended', url()->current());

            $this->redirectRoute('customer.login', navigate: false);

            return;
        }

        $item = app(ItemRepositoryContract::class)->findPubliclyListed($itemId);

        if ($item === null) {
            $this->notice('That item is no longer available.');

            return;
        }

        try {
            app(AddToCartAction::class)->handle($customer, $item, 1);
        } catch (CartLineDeniedException $e) {
            // The exception message is already written for a customer to read.
            $this->notice($e->getMessage());

            return;
        }

        $this->notice($item->name.' is in your basket.');
    }

    public function render()
    {
        $category = $this->resolvedCategory();

        // Not `category`: that is the slug property, and Livewire's own public
        // properties reach the view under their own names.
        return view('customer::catalog.listing', [
            'shelf' => $category,
            'subcategories' => $category->children,
            'items' => $this->listedItems(),
            'locationLabel' => $this->locationPincode(),
        ])->layoutData([
            'title' => 'Shop '.$category->name.' | ZOONE ONE',
        ]);
    }

    /** The page of cards the view renders — strings only, no models in Blade. */
    private function listedItems(): LengthAwarePaginator
    {
        return app(ItemRepositoryContract::class)
            ->publicListingQuery(
                $this->categoryIds(),
                $this->minPaise(),
                $this->maxPaise(),
                $this->sortKey(),
                // From the header, not from this screen's own filters, and so
                // not cleared by clearFilters(): the location is shared by
                // every storefront screen and only the header changes it.
                $this->locationPincode(),
                $this->searchTerm(),
            )
            ->paginate(self::PER_PAGE)
            ->through(fn ($item): array => $this->listingCard($item));
    }

    /**
     * The category this URL names, or a 404. Memoized per request only: the
     * property is private, so Livewire never carries a model across requests.
     */
    protected function resolvedCategory(): Category
    {
        if ($this->resolved === null) {
            $this->resolved = app(CatalogRepositoryContract::class)
                ->activeCategoryBySlug($this->category) ?? abort(404);
        }

        return $this->resolved;
    }

    /** The shared toast in the shell, driven from chrome.js by the page script. */
    private function notice(string $message): void
    {
        $this->dispatch('catalog-notice', message: $message);
    }
}
