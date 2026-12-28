<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Models\Category;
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
 * a service category. Each card is one approved provider with a bookable
 * service in this category, with its services to add or book there; Select
 * provider opens the booking form for that provider's service. Entering from
 * a service page skips this step, because a service already belongs to one
 * provider.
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
        $this->category();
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

        $providers = $services->providerDirectoryQuery($filters, $this->sort)->paginate(self::PER_PAGE);
        $ids = $providers->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->all();

        return view('customer::service.provider-selection', [
            'category' => $category,
            'providers' => $providers,
            'facts' => $facts->forSellers($providers->getCollection()),
            'servicesBySeller' => $services->servicesForSellers($ids, [(int) $category->id]),
            'locationLabel' => $facts->locationLabel(),
        ])->title('Choose a provider · '.$category->name);
    }

    private function category(): Category
    {
        return app(ServiceRepositoryContract::class)->findServiceCategory($this->categorySlug)
            ?? throw new NotFoundHttpException;
    }
}
