<?php

declare(strict_types=1);

namespace Modules\Customer\Store\Livewire;

use App\Enums\BusinessType;
use App\Lodging\LodgingDoor;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\OfferRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/stores` — the public store directory.
 *
 * A browse screen with four filters, one sort box and server-side pagination.
 * Every clause lives in SellerRepository::publiclyListedQuery(), which selects
 * APPROVED stores only and whitelists the sort key, so nothing a visitor types
 * in the query string can name a column or reach an unapproved row.
 *
 * A fifth filter is not on the screen: the header's location. It comes from
 * the session rather than the query string, because every storefront screen
 * shares it, and `clearFilters()` deliberately leaves it alone — a store
 * filter must not silently widen the customer's location back out.
 *
 * The design's rating, review-count and favourite affordances are deliberately
 * absent: the domain has no reviews table yet. Per-store distance appears on
 * the store profile, where there is one store rather than a page of them.
 * See docs/map/customer-stores.md.
 */
#[Layout('customer::layouts.app')]
#[Title('Local Stores')]
final class StoreDirectory extends Component
{
    use Concerns\FocusesFirstInvalidField;
    use ReadsCustomerLocation;
    use WithPagination;

    public const PER_PAGE = 8;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'in', except: '')]
    public string $businessType = '';

    #[Url(as: 'get', except: '')]
    public string $fulfilment = '';

    #[Url(as: 'open', except: false)]
    public bool $openNow = false;

    #[Url(as: 'sort', except: 'name')]
    public string $sort = 'name';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:80'],
            'businessType' => ['nullable', 'in:'.implode(',', BusinessType::values())],
            'fulfilment' => ['nullable', 'in:delivery,pickup'],
            'openNow' => ['boolean'],
            'sort' => ['required', 'in:name,newest,delivery_fee'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'search.string' => 'Search for a store by name, city or pincode.',
            'search.max' => 'Keep the search under 80 characters.',
            'businessType.in' => 'Choose a store category from the list.',
            'fulfilment.in' => 'Choose either home delivery or Self Pickup.',
            'openNow.boolean' => 'Open now is either on or off.',
            'sort.required' => 'Choose how the stores should be ordered.',
            'sort.in' => 'Choose one of the listed sort orders.',
        ];
    }

    /** Any filter change validates its own field and restarts at page one. */
    public function updated(string $property): void
    {
        $this->resetPage();
        $this->validateFieldAndFocus($property);
    }

    public function selectVertical(string $businessType): void
    {
        $this->businessType = BusinessType::tryFrom($businessType)?->value ?? '';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'businessType', 'fulfilment', 'openNow', 'sort']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(): View
    {
        $sellers = app(SellerRepositoryContract::class);

        $stores = $sellers->publiclyListedQuery($this->filters(), $this->sort)
            ->paginate(self::PER_PAGE);

        return view('customer::store.directory', [
            'stores' => $stores,
            // One query for the whole page of cards: seller id => best offer.
            'bestOffers' => app(OfferRepositoryContract::class)->bestForStores($stores->pluck('id')->all(), IstDate::now()),
            'takingRooms' => app(LodgingDoor::class)->openAmong($stores->items()),
            'sortOptions' => $sellers->publicSortOptions(),
            'verticals' => app(CatalogRepositoryContract::class)->activeBusinessTypes(),
            // A type under another one, as Lodging, shows as the button it is under.
            'chosenType' => BusinessType::tryFrom($this->businessType)?->shownAs()->value,
            'locationLabel' => $this->locationPincode(),
        ]);
    }

    /**
     * @return array{
     *     search: string, business_type: string, fulfilment: string,
     *     open_now: bool, serves_pincode: ?string
     * }
     */
    private function filters(): array
    {
        return [
            'search' => $this->search,
            'business_type' => $this->businessType,
            'fulfilment' => $this->fulfilment,
            'open_now' => $this->openNow,

            // Not a #[Url] filter and not resettable by clearFilters(): the
            // location is the header's, shared by every screen, and a store
            // filter must not silently drop it. Only the header clears it.
            'serves_pincode' => $this->locationPincode(),
        ];
    }
}
