<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Enums\BusinessType;
use App\Places\TypePages;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Service\Support\ProviderFacts;

/**
 * `/services` — the Services vertical's landing page: service categories as
 * tiles, then a filterable directory of every bookable service of approved
 * providers, one card each. Every clause lives in
 * ServiceRepository::serviceDirectoryQuery(); the header location narrows
 * the list to services of providers serving that pincode.
 *
 * The design's "Available this week" filter is left out: every listed
 * provider has a weekly slot template, so it would filter nothing.
 */
#[Layout('customer::layouts.app')]
#[Title('Services')]
final class ServiceDirectory extends Component
{
    use Concerns\AddsServicesAtTheirShop;
    use Concerns\ReportsBookingErrors;
    use WithPagination;

    public const PER_PAGE = 9;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var list<int> */
    #[Url(as: 'cat', except: [])]
    public array $categoryIds = [];

    #[Url(as: 'rating', except: 0)]
    public float $minRating = 0;

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    #[Url(as: 'today', except: false)]
    public bool $today = false;

    #[Url(as: 'sort', except: 'recommended')]
    public string $sort = 'recommended';

    public function mount(): void
    {
        $this->openChosenStores();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:80'],
            'categoryIds' => ['array'],
            'categoryIds.*' => ['integer', 'min:1'],
            'minRating' => ['numeric', 'in:0,4,4.5'],
            'minPrice' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'maxPrice' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'today' => ['boolean'],
            'sort' => ['required', 'in:recommended,rating,price_asc,price_desc'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'search.max' => 'Keep the search under 80 characters.',
            'categoryIds.*.integer' => 'Choose a category from the list.',
            'minRating.in' => 'Choose one of the listed ratings.',
            'minPrice.integer' => 'Enter the minimum price in whole rupees.',
            'maxPrice.integer' => 'Enter the maximum price in whole rupees.',
            'minPrice.min' => 'The minimum price cannot be negative.',
            'maxPrice.min' => 'The maximum price cannot be negative.',
            'sort.in' => 'Choose one of the listed sort orders.',
        ];
    }

    public function updated(string $property): void
    {
        $this->resetPage();
        $this->validateFieldAndFocus(str_contains($property, '.') ? strtok($property, '.') : $property);
        $this->openChosenStores();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'categoryIds', 'minRating', 'minPrice', 'maxPrice', 'today', 'sort']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(ServiceRepositoryContract $services, ProviderFacts $facts): View
    {
        $filters = [
            'search' => $this->search,
            'category_ids' => array_values(array_map('intval', $this->categoryIds)),
            'min_rating' => $this->minRating,
            'min_price_paise' => $this->rupeesToPaise($this->minPrice),
            'max_price_paise' => $this->rupeesToPaise($this->maxPrice),
            'today' => $this->today,
        ];

        $serving = $facts->servingIds();
        if ($serving !== null) {
            $filters['store_ids'] = $serving;
        }

        $page = $services->serviceDirectoryQuery($filters, $this->sort)->paginate(self::PER_PAGE);

        return view('customer::service.directory', [
            'categories' => $this->categories(),
            'services' => $page,
            'facts' => $facts->forSellers($page->getCollection()->pluck('seller')->unique('id')),
            'locationLabel' => $facts->locationLabel(),
        ]);
    }

    /** The Service section of the category directory, so both pages list the same categories. */
    private function categories(): Collection
    {
        return app(CatalogRepositoryContract::class)->publicDirectory()->firstWhere('type', BusinessType::Service)?->rootCategories
            ?? new Collection;
    }

    /**
     * A lodging or petrol pump category holds no service to list here: choosing
     * it opens its stores. It does not stay chosen, so Back returns to the services.
     */
    private function openChosenStores(): void
    {
        if ($this->categoryIds === []) {
            return;
        }

        foreach ($this->categories() as $category) {
            $stores = TypePages::insteadOfItems($category->businessType());
            $others = array_values(array_filter($this->categoryIds, fn (mixed $id): bool => (int) $id !== (int) $category->id));

            if ($stores !== null && count($others) < count($this->categoryIds)) {
                $this->categoryIds = $others;
                $this->redirect($stores, navigate: true);

                return;
            }
        }
    }

    private function rupeesToPaise(string $rupees): int
    {
        return ctype_digit($rupees) ? (int) $rupees * 100 : 0;
    }
}
