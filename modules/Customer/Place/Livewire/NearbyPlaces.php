<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Enums\BusinessType;
use App\Models\Category;
use App\Places\NearbyListing;
use App\Places\TypePages;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\MapPoint;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Place\Support\NearbyNote;
use Modules\Customer\Place\Support\PlacePins;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/places` — "what is around me".
 *
 * All and the category tabs list the places the admin added and the approved
 * stores (NearbyListing). The "ZooneOne stores" tab is the approved stores
 * alone, with their own filters, through NearbyPlaceRepository. Nothing comes
 * from Google but the map. `?type=` is `all`, `stores` or the slug of an active
 * marketplace category; anything else means All.
 *
 * Distances are from the customer's GPS point when they gave it, else from the
 * centre of their pincode. The point stays on the server: no property, map or
 * link of this page holds it.
 */
#[Layout('customer::layouts.app')]
#[Title('Nearby Places')]
final class NearbyPlaces extends Component
{
    use Concerns\FocusesFirstInvalidField;
    use Concerns\ListsEntries;
    use ReadsCustomerLocation;
    use WithPagination;

    /** Cards per page, on every tab. */
    public const PER_PAGE = 8;

    public const ALL = 'all';

    public const STORES = 'stores';

    #[Url(as: 'type', except: self::ALL)]
    public string $type = self::ALL;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'in', except: '')]
    public string $businessType = '';

    #[Url(as: 'km', except: 5)]
    public int $withinKm = 5;

    #[Url(as: 'open', except: false)]
    public bool $openNow = false;

    #[Url(as: 'sort', except: 'nearest')]
    public string $sort = 'nearest';

    public function mount(): void
    {
        // A crafted ?km= falls back to the default instead of erroring.
        $this->withinKm = in_array($this->withinKm, NearbyPlaceRepositoryContract::RADII_KM, true) ? $this->withinKm : 5;
        $this->openOwnList();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:80'],
            'businessType' => ['nullable', 'in:'.implode(',', BusinessType::values())],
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
            'businessType.in' => 'Choose a category from the list.',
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

        // render() turns an unknown tab into All, so there is nothing to refuse.
        if ($property !== 'type') {
            $this->validateFieldAndFocus($property);
        }
    }

    public function selectType(string $type): void
    {
        $this->type = $type;
        $this->resetValidation();
        $this->resetPage();
        $this->openOwnList();
    }

    /** The tab of a petrol pump or market yard category opens the list of its type. */
    private function openOwnList(): void
    {
        $list = TypePages::listOf($this->chosenCategory()?->businessType());

        if ($list !== null) {
            $this->redirect($list, navigate: true);
        }
    }

    public function selectVertical(string $businessType): void
    {
        $this->businessType = BusinessType::tryFrom($businessType)?->value ?? '';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'businessType', 'withinKm', 'openNow', 'sort']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(): View
    {
        $pincode = $this->locationPincode();
        $gps = app(CustomerLocation::class)->gps();
        $point = app(CustomerLocation::class)->point();
        $category = $this->chosenCategory();
        $shared = [
            'locationLabel' => $pincode,
            'radii' => Arr::sort(NearbyPlaceRepositoryContract::RADII_KM),
            'km' => $this->radius(),
            // Whether distances can be measured: no without a location too.
            'measured' => $gps !== null || $point !== null,
            'fromGps' => $gps !== null,
            'roughBy' => $gps?->roughBy(),
            // Only for a map without pins, so the pincode's centre will do.
            'centre' => PlacePins::centre($point),
            // The chosen tab stays even when it has nothing, so a link to it opens it.
            'tabs' => app(NearbyListing::class)->categories($category?->id),
        ];

        if ($this->type === self::STORES) {
            return view('customer::place.nearby', $shared + $this->storeData($pincode, $gps));
        }

        return view('customer::place.nearby', $shared + $this->entryData($category, $gps) + ['category' => $category]);
    }

    /**
     * The category of the open tab; null on All and Stores. An unknown slug, a
     * subcategory's, or one switched off since opens All.
     */
    private function chosenCategory(): ?Category
    {
        if (in_array($this->type, [self::ALL, self::STORES], true)) {
            return null;
        }

        $category = app(CatalogRepositoryContract::class)->activeCategoryBySlug($this->type);

        if ($category?->isRoot() !== true) {
            $this->type = self::ALL;

            return null;
        }

        return $category;
    }

    /** @return array<string, mixed> */
    private function storeData(?string $pincode, ?MapPoint $gps): array
    {
        $found = app(NearbyPlaceRepositoryContract::class)->page([
            'pincode' => $pincode,
            'gps' => $gps,
            'search' => $this->search,
            'business_type' => $this->businessType,
            'within_km' => $this->withinKm,
            'open_now' => $this->openNow,
            'sort' => $this->sort,
        ], self::PER_PAGE, $this->getPage());

        return [
            'found' => $found,
            'pins' => $found->rows->getCollection()->flatMap(fn ($place): array => PlacePins::forStore($place))->all(),
            'unmet' => NearbyNote::unmet(trim($this->search) !== '', $this->openNow, $this->businessType !== ''),
            'verticals' => app(CatalogRepositoryContract::class)->activeBusinessTypes(),
            // A type under another one, as Lodging, shows as the button it is under.
            'chosenType' => BusinessType::tryFrom($this->businessType)?->shownAs()->value,
            'sortOptions' => NearbyPlaceRepositoryContract::SORTS,
        ];
    }
}
