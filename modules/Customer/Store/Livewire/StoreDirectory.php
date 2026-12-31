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
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/stores` — the public store directory.
 *
 * A browse screen with five filters, one sort box and server-side pagination.
 * Every clause lives in SellerRepository::publiclyListedQuery(), which selects
 * APPROVED stores only and whitelists the sort key, so nothing a visitor types
 * in the query string can name a column or reach an unapproved row.
 *
 * A sixth filter is not on the screen: the header's location. It comes from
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

    public const ALL = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'in', except: '')]
    public string $businessType = '';

    /** ALL, the slug of the category chosen in the filter, or '' for no choice: see showTypeUnderButton(). */
    #[Url(as: 'cat', except: self::ALL)]
    public string $categorySlug = self::ALL;

    #[Url(as: 'get', except: '')]
    public string $fulfilment = '';

    #[Url(as: 'open', except: false)]
    public bool $openNow = false;

    #[Url(as: 'sort', except: 'name')]
    public string $sort = 'name';

    /** The category directory, read once a request. */
    private ?Collection $directory = null;

    public function mount(): void
    {
        $this->keepListedCategory();
        $this->showTypeUnderButton();
    }

    /** @return array<string, list<string|In>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:80'],
            'businessType' => ['nullable', 'in:'.implode(',', BusinessType::values())],
            'categorySlug' => ['nullable', 'string', Rule::in([self::ALL, ...$this->categories()->pluck('slug')])],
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
            'businessType.in' => 'Choose a business type from the list.',
            'categorySlug.in' => 'Choose a store category from the list.',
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

    /** The filter chooses within the button on top, so ?in=lodging becomes Service. */
    public function updatedCategorySlug(): void
    {
        $this->businessType = BusinessType::tryFrom($this->businessType)?->shownAs()->value ?? '';
    }

    public function selectVertical(string $businessType): void
    {
        $this->businessType = BusinessType::tryFrom($businessType)?->value ?? '';
        $this->keepListedCategory();
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'businessType', 'categorySlug', 'fulfilment', 'openNow', 'sort']);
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
            'verticals' => $this->directory(),
            'categories' => $this->categories(),
            // A type under another one, as Lodging, shows as the button it is under.
            'chosenType' => BusinessType::tryFrom($this->businessType)?->shownAs()->value,
            'locationLabel' => $this->locationPincode(),
        ]);
    }

    private function directory(): Collection
    {
        return $this->directory ??= app(CatalogRepositoryContract::class)->publicDirectory();
    }

    /** The categories of the button chosen on top; of every button for "All stores". */
    private function categories(): Collection
    {
        $button = BusinessType::tryFrom($this->businessType)?->shownAs();

        return $this->directory()
            ->when($button !== null, fn (Collection $groups) => $groups->where('type', $button))
            ->flatMap(fn (object $group): Collection => $group->rootCategories);
    }

    /** A category that is not in the filter, or not under the button on top, does not stay chosen. */
    private function keepListedCategory(): void
    {
        if (! $this->categories()->contains('slug', $this->categorySlug)) {
            $this->categorySlug = self::ALL;
        }
    }

    /**
     * An address may name a type that is under a button, as ?in=lodging. It
     * lists every store of that type, and the filter shows the type's one
     * category as chosen; none when it has several. Another category in the
     * address is chosen under the button instead.
     */
    private function showTypeUnderButton(): void
    {
        $type = BusinessType::tryFrom($this->businessType);

        if ($type?->under() === null) {
            return;
        }

        $own = $this->categories()->where('business_type', $type);
        $only = $own->count() === 1 ? $own->first()->slug : '';

        if (in_array($this->categorySlug, [self::ALL, $only], true)) {
            $this->categorySlug = $only;
        } else {
            $this->businessType = $type->shownAs()->value;
        }
    }

    /**
     * @return array{
     *     search: string, business_type: string, category_id: ?int, fulfilment: string,
     *     open_now: bool, serves_pincode: ?string
     * }
     */
    private function filters(): array
    {
        $wholeType = BusinessType::tryFrom($this->businessType)?->under() !== null;

        return [
            'search' => $this->search,
            'business_type' => $this->businessType,
            // See showTypeUnderButton(): there the category is only shown as chosen.
            'category_id' => $wholeType ? null : $this->categories()->firstWhere('slug', $this->categorySlug)?->id,
            'fulfilment' => $this->fulfilment,
            'open_now' => $this->openNow,

            // Not a #[Url] filter and not resettable by clearFilters(): the
            // location is the header's, shared by every screen, and a store
            // filter must not silently drop it. Only the header clears it.
            'serves_pincode' => $this->locationPincode(),
        ];
    }
}
