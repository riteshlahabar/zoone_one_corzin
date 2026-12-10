<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\PlaceType;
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
 * Two kinds of tab. The place-type tabs (All, Hospitals, ATMs…) list real
 * public places from OpenStreetMap through NearbyPlacesSource. The
 * "ZooneOne stores" tab is the original listing of approved stores through
 * NearbyPlaceRepository, unchanged. `?type=` is whitelisted against
 * PlaceType plus `all` / `stores`, so it never reaches a query as text.
 * See docs/map/nearby-places-osm.md and docs/map/customer-places.md.
 */
#[Layout('customer::layouts.app')]
#[Title('Nearby Places | ZOONE ONE')]
final class NearbyPlaces extends Component
{
    use Concerns\FocusesFirstInvalidField;
    use Concerns\ListsOsmPlaces;
    use ReadsCustomerLocation;
    use WithPagination;

    public const PER_PAGE = 8;

    public const ALL = 'all';

    public const STORES = 'stores';

    #[Url(as: 'type', except: self::ALL)]
    public string $type = self::ALL;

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

    /** The tab keys, in the design's order. @return list<string> */
    public static function tabKeys(): array
    {
        return [self::ALL, ...array_map(fn (PlaceType $t): string => $t->value, PlaceType::cases()), self::STORES];
    }

    public function mount(): void
    {
        // A crafted ?type= or ?km= falls back to the default instead of erroring.
        $this->type = in_array($this->type, self::tabKeys(), true) ? $this->type : self::ALL;
        $this->withinKm = in_array($this->withinKm, $this->radii(), true) ? $this->withinKm : 5;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', self::tabKeys())],
            'search' => ['nullable', 'string', 'max:80'],
            'superCategoryId' => ['integer', 'min:0'],
            'withinKm' => ['required', 'integer', 'in:'.implode(',', $this->radii())],
            'openNow' => ['boolean'],
            'sort' => ['required', 'in:'.implode(',', array_keys(NearbyPlaceRepositoryContract::SORTS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.required' => 'Choose a place type.',
            'type.in' => 'Choose one of the listed place types.',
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

    public function selectType(string $type): void
    {
        $this->type = in_array($type, self::tabKeys(), true) ? $type : self::ALL;

        if (! in_array($this->withinKm, $this->radii(), true)) {
            $this->withinKm = 5;
        }

        $this->resetValidation();
        $this->resetPage();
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
        $shared = ['locationLabel' => $pincode, 'radii' => $this->radii(), 'tabs' => PlaceType::cases()];

        if ($this->type === self::STORES) {
            return view('customer::place.nearby', $shared + $this->storeData($pincode));
        }

        $placeType = PlaceType::tryFrom($this->type);

        return view('customer::place.nearby', $shared + $this->osmData($placeType, self::PER_PAGE) + [
            'placeType' => $placeType,
        ]);
    }

    /** @return list<int> the radius choices of the current tab */
    private function radii(): array
    {
        return $this->type === self::STORES ? NearbyPlaceRepositoryContract::RADII_KM : NearbyPlacesSource::RADII_KM;
    }

    /** @return array<string, mixed> */
    private function storeData(?string $pincode): array
    {
        $places = app(NearbyPlaceRepositoryContract::class)->page([
            'pincode' => $pincode,
            'search' => $this->search,
            'super_category_id' => $this->superCategoryId,
            'within_km' => $this->withinKm,
            'open_now' => $this->openNow,
            'sort' => $this->sort,
        ], self::PER_PAGE, max(1, $this->getPage()));

        return [
            'places' => $places,
            'measured' => $places->getCollection()->contains(fn ($p) => $p->distanceKm !== null),
            'verticals' => app(CatalogRepositoryContract::class)->activeSuperCategories(),
            'sortOptions' => NearbyPlaceRepositoryContract::SORTS,
        ];
    }
}
