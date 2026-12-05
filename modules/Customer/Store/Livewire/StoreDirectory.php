<?php

declare(strict_types=1);

namespace Modules\Customer\Store\Livewire;

use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * `/stores` — the public store directory.
 *
 * A browse screen with four filters, one sort box and server-side pagination.
 * Every clause lives in SellerRepository::publiclyListedQuery(), which selects
 * APPROVED stores only and whitelists the sort key, so nothing a visitor types
 * in the query string can name a column or reach an unapproved row.
 *
 * The design's rating, review-count, favourite and distance affordances are
 * deliberately absent: the domain has no reviews table and a guest has no pin
 * to measure a distance from. Distance and delivery reach appear on the store
 * profile, where there is one store and a signed-in customer may have an
 * address. See docs/map/customer-stores.md.
 */
#[Layout('customer::layouts.app')]
#[Title('Local Stores | ZOONE ONE')]
final class StoreDirectory extends Component
{
    use Concerns\FocusesFirstInvalidField;
    use WithPagination;

    public const PER_PAGE = 8;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'in', except: 0)]
    public int $superCategoryId = 0;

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
            'superCategoryId' => ['integer', 'min:0'],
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
            'superCategoryId.integer' => 'Choose a store category from the list.',
            'superCategoryId.min' => 'Choose a store category from the list.',
            'fulfilment.in' => 'Choose either home delivery or store pickup.',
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

    public function selectVertical(int $superCategoryId): void
    {
        $this->superCategoryId = max(0, $superCategoryId);
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'superCategoryId', 'fulfilment', 'openNow', 'sort']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(): View
    {
        $sellers = app(SellerRepositoryContract::class);

        return view('customer::store.directory', [
            'stores' => $sellers->publiclyListedQuery($this->filters(), $this->sort)
                ->paginate(self::PER_PAGE),
            'sortOptions' => $sellers->publicSortOptions(),
            'verticals' => app(CatalogRepositoryContract::class)->activeSuperCategories(),
        ]);
    }

    /** @return array{search: string, super_category_id: int, fulfilment: string, open_now: bool} */
    private function filters(): array
    {
        return [
            'search' => $this->search,
            'super_category_id' => $this->superCategoryId,
            'fulfilment' => $this->fulfilment,
            'open_now' => $this->openNow,
        ];
    }
}
