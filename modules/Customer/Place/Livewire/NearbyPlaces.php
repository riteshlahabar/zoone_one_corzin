<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/places` — "what is around me".
 *
 * A place is an approved store (the platform holds no other place data).
 * Distance is measured from the header's pincode, so the screen has nothing
 * to measure until a location is chosen; it then lists every approved store
 * without distance rather than an empty page. NearbyPlaceRepository owns
 * every clause and whitelists the radius and sort, so the query string can
 * never name a column or reach an unapproved row. See docs/map/customer-places.md.
 */
#[Layout('customer::layouts.app')]
#[Title('Nearby Places | ZOONE ONE')]
final class NearbyPlaces extends Component
{
    use Concerns\FocusesFirstInvalidField;
    use ReadsCustomerLocation;
    use WithPagination;

    public const PER_PAGE = 8;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'in', except: 0)]
    public int $superCategoryId = 0;

    #[Url(as: 'km', except: 5)]
    public int $withinKm = 5;

    #[Url(as: 'open', except: false)]
    public bool $openNow = false;

    #[Url(as: 'sort', except: 'nearest')]
    public string $sort = 'nearest';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:80'],
            'superCategoryId' => ['integer', 'min:0'],
            'withinKm' => ['required', 'integer', 'in:'.implode(',', NearbyPlaceRepositoryContract::RADII_KM)],
            'openNow' => ['boolean'],
            'sort' => ['required', 'in:'.implode(',', array_keys(NearbyPlaceRepositoryContract::SORTS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'search.string' => 'Search for a place by name, city or pincode.',
            'search.max' => 'Keep the search under 80 characters.',
            'superCategoryId.integer' => 'Choose a category from the list.',
            'superCategoryId.min' => 'Choose a category from the list.',
            'withinKm.required' => 'Choose how far to look.',
            'withinKm.integer' => 'Choose one of the listed distances.',
            'withinKm.in' => 'Choose one of the listed distances.',
            'openNow.boolean' => 'Open now is either on or off.',
            'sort.required' => 'Choose how the places should be ordered.',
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
        $this->reset(['search', 'superCategoryId', 'withinKm', 'openNow', 'sort']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(): View
    {
        $pincode = $this->locationPincode();
        $places = app(NearbyPlaceRepositoryContract::class)->page([
            'pincode' => $pincode,
            'search' => $this->search,
            'super_category_id' => $this->superCategoryId,
            'within_km' => $this->withinKm,
            'open_now' => $this->openNow,
            'sort' => $this->sort,
        ], self::PER_PAGE, max(1, $this->getPage()));

        return view('customer::place.nearby', [
            'places' => $places,
            'measured' => $places->getCollection()->contains(fn ($p) => $p->distanceKm !== null),
            'verticals' => app(CatalogRepositoryContract::class)->activeSuperCategories(),
            'radii' => NearbyPlaceRepositoryContract::RADII_KM,
            'sortOptions' => NearbyPlaceRepositoryContract::SORTS,
            'locationLabel' => $pincode,
        ]);
    }
}
