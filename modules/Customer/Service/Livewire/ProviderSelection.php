<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Models\Category;
use App\Places\TypePages;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Service\Support\ProviderFacts;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * `/services/category/{category}` — the design's provider step, entered from
 * a service category. Each card is one bookable service of this category, to
 * add or book there, with its provider. Entering from a service page skips
 * this step, because a service already belongs to one provider.
 */
#[Layout('customer::layouts.app')]
final class ProviderSelection extends Component
{
    use Concerns\AddsServicesAtTheirShop;
    use WithPagination;

    public const PER_PAGE = 8;

    public string $categorySlug;

    #[Url(as: 'show', except: 'all')]
    public string $chip = 'all';

    #[Url(as: 'sort', except: 'recommended')]
    public string $sort = 'recommended';

    public function mount(string $category): void
    {
        $this->categorySlug = $category;

        // A lodging or petrol pump category has no services to choose from: its stores are shown instead.
        $stores = TypePages::insteadOfItems($this->category()->businessType());

        if ($stores !== null) {
            $this->redirect($stores);
        }
    }

    public function setChip(string $chip): void
    {
        $this->chip = in_array($chip, ['all', 'top', 'today', 'budget'], true) ? $chip : 'all';
        $this->sort = $this->chip === 'budget' ? 'price_asc' : $this->sort;
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, ['recommended', 'rating', 'price_asc'], true)) {
            $this->sort = 'recommended';
        }
        $this->resetPage();
    }

    public function render(ServiceRepositoryContract $services, ProviderFacts $facts): View
    {
        $category = $this->category();
        $filters = [
            'category_ids' => [(int) $category->id],
            'min_rating' => $this->chip === 'top' ? 4.5 : 0,
            'today' => $this->chip === 'today',
        ];

        $serving = $facts->servingIds();
        if ($serving !== null) {
            $filters['store_ids'] = $serving;
        }

        $page = $services->serviceDirectoryQuery($filters, $this->sort)->paginate(self::PER_PAGE);

        return view('customer::service.provider-selection', [
            'category' => $category,
            'services' => $page,
            'facts' => $facts->forSellers($page->getCollection()->pluck('seller')->unique('id')),
            'locationLabel' => $facts->locationLabel(),
        ])->title('Choose a service · '.$category->name);
    }

    private function category(): Category
    {
        return app(ServiceRepositoryContract::class)->findServiceCategory($this->categorySlug)
            ?? throw new NotFoundHttpException;
    }
}
