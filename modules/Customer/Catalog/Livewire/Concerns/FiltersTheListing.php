<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\Money;
use Livewire\Attributes\Url;

/**
 * The listing's filter and sort state: the sub-category chips, the price band
 * and the sort select, plus the validation the price band needs.
 *
 * Kept apart from ItemListing so neither file has two reasons to change — the
 * component resolves the category and writes to the basket, this decides which
 * rows the repository is asked for.
 *
 * Nothing here builds a query. It produces the three arguments
 * ItemRepository::publicListingQuery() takes: a list of category ids, a price
 * band in paise, and one of ItemRepositoryContract::PUBLIC_SORTS.
 */
trait FiltersTheListing
{
    private const MAX_SEARCH = 100;

    /**
     * The chosen sub-categories. Always intersected with this category's own
     * children before use, so a hand-edited payload cannot list a branch of
     * some other vertical through this URL.
     *
     * @var list<int>
     */
    #[Url(as: 'subs', except: [])]
    public array $subs = [];

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    #[Url(as: 'sort', except: 'recommended')]
    public string $sort = 'recommended';

    /** Words matched against the item name and the seller's search tags. */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** Rupee amounts as typed. Money turns them into paise; nothing stays a float. */
    protected function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:'.self::MAX_SEARCH],
            'minPrice' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'maxPrice' => array_values(array_filter([
                'nullable', 'numeric', 'min:0', 'max:1000000',
                // Only comparable once there is something to compare against.
                is_numeric(trim($this->minPrice)) ? 'gte:minPrice' : null,
            ])),
        ];
    }

    /** One specific message per field per rule — never a generic form error. */
    protected function messages(): array
    {
        return [
            'search.max' => 'Keep the search to '.self::MAX_SEARCH.' characters or fewer.',
            'minPrice.numeric' => 'Enter the lowest price as a number, like 499.',
            'minPrice.min' => 'The lowest price cannot be less than ₹0.',
            'minPrice.max' => 'The lowest price cannot be more than ₹10,00,000.',
            'maxPrice.numeric' => 'Enter the highest price as a number, like 2499.',
            'maxPrice.min' => 'The highest price cannot be less than ₹0.',
            'maxPrice.max' => 'The highest price cannot be more than ₹10,00,000.',
            'maxPrice.gte' => 'The highest price must be at least the lowest price.',
        ];
    }

    /**
     * Apply the price band. Validated lowest-first, so the field chrome.js is
     * told to scroll to and highlight really is the first invalid one.
     */
    public function applyFilters(): void
    {
        $this->validateFieldAndFocus('search');
        $this->validateFieldAndFocus('minPrice');
        $this->validateFieldAndFocus('maxPrice');

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->subs = [];
        $this->minPrice = '';
        $this->maxPrice = '';
        $this->search = '';
        $this->sort = 'recommended';

        $this->resetValidation();
        $this->resetPage();
    }

    /** The sub-category strip: one branch at a time, or the whole category. */
    public function selectSub(?int $id = null): void
    {
        $this->subs = $id === null
            ? []
            : array_values(array_intersect([$id], $this->childIds()));

        $this->resetPage();
    }

    public function updatedSubs(): void
    {
        $this->keepOwnSubs();
        $this->resetPage();
    }

    /**
     * Sanitised rather than rejected: the UI cannot produce a foreign id,
     * so a value that is not one of this category's children is noise.
     */
    protected function keepOwnSubs(): void
    {
        $this->subs = array_values(array_intersect(
            array_map('intval', $this->subs),
            $this->childIds(),
        ));
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    /**
     * The category branch to list: the chosen sub-categories and everything
     * under them, or the whole category when nothing is chosen.
     *
     * @return list<int>
     */
    protected function categoryIds(): array
    {
        $category = $this->resolvedCategory();
        $catalog = app(CatalogRepositoryContract::class);
        $chosen = array_values(array_intersect($this->subs, $this->childIds()));

        if ($chosen === []) {
            return [(int) $category->id, ...$catalog->descendantIds($category)];
        }

        $ids = [];

        foreach ($category->children as $child) {
            if (in_array((int) $child->id, $chosen, true)) {
                $ids = [...$ids, (int) $child->id, ...$catalog->descendantIds($child)];
            }
        }

        return $ids;
    }

    /** The search as the repository takes it; an over-long `?q=` is ignored. */
    protected function searchTerm(): ?string
    {
        $term = trim($this->search);

        return $term === '' || mb_strlen($term) > self::MAX_SEARCH ? null : $term;
    }

    protected function minPaise(): ?int
    {
        return $this->paise($this->minPrice);
    }

    protected function maxPaise(): ?int
    {
        return $this->paise($this->maxPrice);
    }

    /** The sort the repository will honour, or the default. */
    protected function sortKey(): string
    {
        return in_array($this->sort, ItemRepositoryContract::PUBLIC_SORTS, true)
            ? $this->sort
            : 'recommended';
    }

    /** @return list<int> this category's active children */
    protected function childIds(): array
    {
        return $this->resolvedCategory()
            ->children
            ->map(fn (Category $child): int => (int) $child->id)
            ->all();
    }

    /**
     * Rupees as typed into paise, or null when there is nothing usable there.
     * The guard matters because `?min=` is a URL parameter: Money::fromRupees()
     * throws on anything that is not a number.
     */
    private function paise(string $rupees): ?int
    {
        $rupees = trim($rupees);

        return is_numeric($rupees) ? Money::fromRupees($rupees)->toPaise() : null;
    }

    abstract protected function resolvedCategory(): Category;
}
