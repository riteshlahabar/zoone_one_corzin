<?php

declare(strict_types=1);

namespace Modules\Customer\Search\Livewire;

use App\Enums\BusinessType;
use App\Models\Item;
use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Catalog\Livewire\Concerns\AddsListedItemToBasket;
use Modules\Customer\Catalog\Livewire\Concerns\BuildsListingCards;
use Modules\Customer\Search\Support\SearchCriteria;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/search?q=…&in=…` — where the header search lands.
 *
 * Without `in` it shows the first few of every group; with it, one group,
 * paginated. A new term or group is a new page load, so the URL is the state:
 * it can be shared and the back button works.
 */
#[Layout('customer::layouts.app')]
#[Title('Search | ZOONE ONE')]
final class SearchResults extends Component
{
    use AddsListedItemToBasket;
    use BuildsListingCards;
    use ReadsCustomerLocation;
    use WithPagination;

    private const PER_PAGE = 12;

    private const PREVIEW = 4;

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

        return view('customer::search.results', [
            'searchable' => $searchable,
            'groups' => SearchCriteria::GROUPS,
            'results' => $searchable ? $this->results($search) : [],
            'locationLabel' => $this->locationPincode(),
        ]);
    }

    /** @return array<string, LengthAwarePaginator> group => its rows, groups with none left out */
    private function results(StorefrontSearchRepositoryContract $search): array
    {
        $results = [];

        foreach ($this->group === '' ? array_keys(SearchCriteria::GROUPS) : [$this->group] as $group) {
            $results[$group] = $this->page($search, $group);
        }

        return array_filter($results, fn (LengthAwarePaginator $rows): bool => $rows->isNotEmpty());
    }

    private function page(StorefrontSearchRepositoryContract $search, string $group): LengthAwarePaginator
    {
        $type = BusinessType::tryFrom($group);

        $query = $type === null
            ? $search->storesQuery($this->term, $this->locationPincode())
            : $search->itemsQuery($type, $this->term, $this->locationPincode());

        $rows = $this->group === ''
            ? $query->paginate(self::PREVIEW, page: 1)
            : $query->paginate(self::PER_PAGE);

        return $type === null ? $rows : $rows->through(fn (Item $item): array => $this->listingCard($item));
    }

    protected function signInReturnUrl(): string
    {
        return route('customer.search', array_filter(['q' => $this->term, 'in' => $this->group]));
    }
}
