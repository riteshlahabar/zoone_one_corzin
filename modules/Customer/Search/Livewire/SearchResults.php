<?php

declare(strict_types=1);

namespace Modules\Customer\Search\Livewire;

use App\Enums\BusinessType;
use App\Lodging\LodgingDoor;
use App\Models\Category;
use App\Models\Item;
use App\Models\Place;
use App\Places\NearbyEntry;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\OfferRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use App\Search\SearchPage;
use App\Search\SearchQuery;
use App\Support\IstDate;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Cart\Livewire\Concerns\AddsFromCards;
use Modules\Customer\Catalog\Livewire\Concerns\BuildsListingCards;
use Modules\Customer\Search\Support\SearchCriteria;
use Modules\Customer\Service\Livewire\Concerns\AddsServicesAtTheirShop;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/search?q=…&in=…` — where the header search lands.
 *
 * Without `in` it shows the first few of every group; with it, one group,
 * paginated. A new term or group is a new page load, so the URL is the state:
 * it can be shared and the back button works.
 *
 * App\Search\SearchQuery says what the text means. A pincode in the box is not
 * a word to look for: it lists every store that sells there with their
 * products, food and services.
 */
#[Layout('customer::layouts.app')]
#[Title('Search')]
final class SearchResults extends Component
{
    use AddsFromCards;
    use AddsServicesAtTheirShop;
    use BuildsListingCards;
    use ReadsCustomerLocation;
    use WithPagination;

    private const PER_PAGE = 12;

    private const PREVIEW = 4;

    /** Categories offered when nothing was found. */
    private const TRY_CATEGORIES = 8;

    #[Locked]
    public string $term = '';

    #[Locked]
    public string $group = '';

    public function mount(): void
    {
        $criteria = SearchCriteria::fromRequest(request());
        $this->term = $criteria->term;
        $this->group = $criteria->group;
    }

    public function render(StorefrontSearchRepositoryContract $search): View
    {
        $searchable = mb_strlen($this->term) >= SearchCriteria::MIN_LENGTH;

        $pincode = SearchCriteria::pincodeIn($this->term);
        $location = $this->locationPincode();
        $results = $searchable ? $this->results($search, $pincode, $location) : [];
        $nothing = $searchable && $results === [];
        $tryStores = $nothing ? $search->search(StorefrontSearchRepositoryContract::STORES, SearchQuery::everything(), $pincode ?? $location, self::PREVIEW, 1) : null;
        $storePage = $results[StorefrontSearchRepositoryContract::STORES] ?? $tryStores;

        return view('customer::search.results', [
            'searchedPincode' => $pincode,
            'noSeller' => $pincode !== null && app(ServingStoreRepositoryContract::class)->idsServingPincode($pincode) === []
                ? Pincode::noSellerMessage($pincode) : null,
            'searchable' => $searchable,
            'groups' => SearchCriteria::GROUPS,
            'results' => $results,
            'inCart' => $this->cardQuantities(),
            // The search finds only services that can be booked now.
            'bookable' => array_column(($results[BusinessType::Service->value] ?? null)?->rows->items() ?? [], 'id'),
            // One query for the store cards: seller id => best offer.
            'bestOffers' => app(OfferRepositoryContract::class)
                ->bestForStores($storePage?->rows->pluck('id')->all() ?? [], IstDate::now()),
            // The lodges among them that can be booked.
            'takingRooms' => app(LodgingDoor::class)->openAmong($storePage?->rows->items() ?? []),
            'locationLabel' => $location,
            'askLocation' => $searchable && $pincode === null && $location === null && SearchQuery::fromText($this->term)->nearMe,
            'tryStores' => $tryStores,
            'tryCategories' => $nothing ? $this->tryCategories() : [],
        ]);
    }

    /** @return array<string, SearchPage> group => its page, groups with none left out */
    private function results(StorefrontSearchRepositoryContract $search, ?string $searchedPincode, ?string $location): array
    {
        $query = SearchQuery::fromText($this->term);
        $results = [];

        foreach ($this->group === '' ? array_keys(SearchCriteria::GROUPS) : [$this->group] as $group) {
            [$perPage, $page] = $this->group === '' ? [self::PREVIEW, 1] : [self::PER_PAGE, max(1, $this->getPage())];

            $found = $searchedPincode === null
                ? $search->search($group, $query, $location, $perPage, $page)
                : $search->atPincode($group, $searchedPincode, $perPage, $page);

            if ($found->rows->isNotEmpty()) {
                $found->rows->through(fn (object $row): mixed => match (true) {
                    $row instanceof Item => $this->listingCard($row),
                    $row instanceof Place => NearbyEntry::fromPlace($row, $found->distances[(int) $row->id] ?? null),
                    default => $row,
                });
                $results[$group] = $found;
            }
        }

        // The kind the text names ("clothing shop"), then what answers every word before what is only close to it.
        return collect($results)
            ->sortBy(fn (SearchPage $found, string $group): int => $query->names($group) ? 0 : 1 + (int) $found->partial)
            ->all();
    }

    /** @return Collection<int, Category> */
    private function tryCategories(): Collection
    {
        return app(CatalogRepositoryContract::class)->marketplaceCategoryQuery()->active()->whereNotNull('business_type')
            ->ordered()->limit(self::TRY_CATEGORIES)->get(['id', 'name', 'slug', 'parent_id', 'business_type'])->toBase();
    }

    protected function signInReturnUrl(): string
    {
        return route('customer.search', array_filter(['q' => $this->term, 'in' => $this->group]));
    }
}
