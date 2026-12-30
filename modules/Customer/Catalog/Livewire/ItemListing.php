<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Places\TypePages;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\CategoryImageUrl;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Cart\Livewire\Concerns\AddsFromCards;
use Modules\Customer\Service\Livewire\Concerns\AddsServicesAtTheirShop;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/c/{category}` — one category's publicly listed shelf.
 *
 * The screen owns no query and no price arithmetic. The category comes from
 * CatalogRepository, the rows from ItemRepository::publicListingQuery() (which
 * is where "a customer may see this" is defined), the basket writes from
 * AddsFromCards, and every rupee figure from App\Support\Money.
 *
 * Two deliberate omissions against the design page: it draws a strike-through
 * MRP with a "% OFF" badge and a star rating, and `items` has neither an MRP
 * column nor a rating. Faking them would be invented data, so the card shows
 * the real price and unit instead (CLAUDE.md: no speculative fields).
 */
#[Layout('customer::layouts.app')]
final class ItemListing extends Component
{
    use AddsFromCards;
    use AddsServicesAtTheirShop;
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
        $shelf = $this->resolvedCategory();

        // Petrol pumps and market yard traders have a list of their own.
        $list = TypePages::listOf($shelf->businessType());

        if ($list !== null) {
            $this->redirect($list);

            return;
        }

        // A lodging category has no products to list: its stores are shown instead.
        if ($shelf->businessType() === BusinessType::Lodging) {
            $this->redirectRoute('customer.stores', ['in' => BusinessType::Lodging->value]);

            return;
        }

        $this->keepOwnSubs();
    }

    public function render()
    {
        $category = $this->resolvedCategory();
        $items = $this->listedItems();

        // Not `category`: that is the slug property, and Livewire's own public
        // properties reach the view under their own names.
        return view('customer::catalog.listing', [
            'shelf' => $category,
            // Only marketplace categories have an image: a subcategory shows its category's.
            'heroImage' => CategoryImageUrl::smallOrPlaceholder(($category->parent ?? $category)->image_path),
            'subcategories' => $category->children,
            'items' => $items,
            'inCart' => $this->cardQuantities(),
            'bookable' => $this->bookableAmong($items->getCollection()->where('service', true)->pluck('id')->all()),
            'locationLabel' => $this->locationPincode(),
        ])->layoutData([
            'title' => 'Shop '.$category->name,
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

    /** Where a guest who pressed Add comes back to after signing in. */
    protected function signInReturnUrl(): string
    {
        return route('customer.catalog', ['category' => $this->category]);
    }
}
