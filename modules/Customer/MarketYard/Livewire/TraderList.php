<?php

declare(strict_types=1);

namespace Modules\Customer\MarketYard\Livewire;

use App\Enums\BusinessType;
use App\Enums\SupplierType;
use App\Enums\TraderOrderBand;
use App\Enums\TraderSort;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\CustomerLocation;
use App\Trader\TraderFilters;
use App\Trader\TraderListing;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Enquiry\Livewire\Concerns\SendsStoreEnquiry;

/**
 * `/market-yard` — the traders and suppliers: sellers' stores and the admin's
 * places of a Market Yard category (TraderListing).
 *
 * The search panel works on its button, the filters beside the list at once.
 * A value no list on the page offers, as in a crafted or old link, narrows
 * nothing.
 */
#[Layout('customer::layouts.app')]
#[Title('Traders & Suppliers')]
final class TraderList extends Component
{
    use SendsStoreEnquiry;
    use WithPagination;

    public const PER_PAGE = 8;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** A subcategory's slug. */
    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $market = '';

    /** @var list<string> */
    #[Url(except: [])]
    public array $types = [];

    #[Url(except: false)]
    public bool $verified = false;

    #[Url(except: '')]
    public string $moq = '';

    /** @var list<string> */
    #[Url(except: [])]
    public array $markets = [];

    #[Url(except: 'recommended')]
    public string $sort = 'recommended';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:80']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['search.max' => 'Keep the search under 80 characters.'];
    }

    /** The button of the search panel; its fields arrive with it. */
    public function find(): void
    {
        $this->validate();
        $this->resetPage();
    }

    /** Any filter beside the list starts again at page one. */
    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'enquiry')) {
            $this->resetPage();
        }
    }

    /** A category tile; no slug shows all commodities. */
    public function pickCategory(string $slug = ''): void
    {
        $this->category = $slug;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'category', 'market', 'types', 'verified', 'moq', 'markets']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(TraderListing $traders, CustomerLocation $location): View
    {
        $around = $traders->around($location->pincode(), $location->gps());
        $categories = $this->categories();
        $markets = $traders->markets($around);

        return view('customer::market-yard.list', [
            'traders' => $traders->page($this->filters($categories, $markets), $around, self::PER_PAGE, $this->getPage()),
            'categories' => $categories,
            'marketNames' => $markets,
            'pincode' => $around?->pincode,
            'measured' => $around?->isMeasured() ?? false,
            'heroImage' => $this->heroImage(),
            ...$this->enquiryView(),
        ]);
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @param  list<string>  $markets
     */
    private function filters(Collection $categories, array $markets): TraderFilters
    {
        $chosen = array_values(array_intersect($this->markets, $markets));

        return new TraderFilters(
            search: mb_substr(trim($this->search), 0, 80),
            categoryId: $categories->firstWhere('slug', $this->category)?->id,
            markets: array_values(array_filter([in_array($this->market, $markets, true) ? [$this->market] : [], $chosen])),
            types: array_values(array_filter(array_map(fn (mixed $type): ?SupplierType => is_string($type) ? SupplierType::tryFrom($type) : null, $this->types))),
            verifiedOnly: $this->verified,
            orderBand: TraderOrderBand::tryFrom($this->moq),
            sort: TraderSort::tryFrom($this->sort) ?? TraderSort::Recommended,
        );
    }

    /** @return Collection<int, Category> the admin's subcategories of Market Yard, A to Z */
    private function categories(): Collection
    {
        return app(CatalogRepositoryContract::class)->subcategoryQuery()->ofBusinessType(BusinessType::MarketYard)
            ->liveBranch()->ordered()->get()->toBase();
    }

    /** The picture the admin gave the Market Yard category; null without one. */
    private function heroImage(): ?string
    {
        return app(CatalogRepositoryContract::class)->marketplaceCategoryQuery()->ofBusinessType(BusinessType::MarketYard)
            ->active()->whereNotNull('image_path')->ordered()->value('image_path');
    }

    /** Where a guest who pressed Send Enquiry comes back to after signing in. */
    private function enquiryReturnUrl(): string
    {
        return route('customer.traders');
    }
}
