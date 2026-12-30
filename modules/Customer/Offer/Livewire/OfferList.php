<?php

declare(strict_types=1);

namespace Modules\Customer\Offer\Livewire;

use App\Enums\BusinessType;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\OfferRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Offer\Support\OfferAudience;
use Modules\Customer\Shell\Concerns\FocusesFirstInvalidField;

/**
 * `/offers` — Offers & Deals: live seller coupons of stores that sell to the
 * header's pincode. Category tabs are the admin's super-categories; the quick
 * filters and sort are whitelisted keys of OfferRepositoryContract, so the
 * query string can never name a column. Server-side pagination.
 */
#[Layout('customer::layouts.app')]
#[Title('Offers & Deals')]
final class OfferList extends Component
{
    use FocusesFirstInvalidField;
    use WithPagination;

    public const PER_PAGE = 9;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'in', except: '')]
    public string $businessType = '';

    #[Url(as: 'deal', except: '')]
    public string $deal = '';

    #[Url(as: 'sort', except: 'featured')]
    public string $sort = 'featured';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:80'],
            'businessType' => ['nullable', 'in:'.implode(',', BusinessType::values())],
            'deal' => ['nullable', 'in:'.implode(',', array_filter(array_keys(OfferRepositoryContract::DEALS)))],
            'sort' => ['required', 'in:'.implode(',', array_keys(OfferRepositoryContract::SORTS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'search.string' => 'Search offers by title or store name.',
            'search.max' => 'Keep the search under 80 characters.',
            'businessType.in' => 'Choose a category from the list.',
            'deal.in' => 'Choose one of the listed deal filters.',
            'sort.required' => 'Choose how the offers should be ordered.',
            'sort.in' => 'Choose one of the listed sort orders.',
        ];
    }

    public function updated(string $property): void
    {
        $this->resetPage();
        $this->validateFieldAndFocus($property);
    }

    public function selectCategory(string $businessType): void
    {
        $this->businessType = BusinessType::tryFrom($businessType)?->value ?? '';
        $this->resetPage();
    }

    public function selectDeal(string $deal): void
    {
        $this->deal = array_key_exists($deal, OfferRepositoryContract::DEALS) ? $deal : '';
        $this->resetPage();
    }

    public function render(): View
    {
        $audience = app(OfferAudience::class);
        $valid = $this->getErrorBag()->isEmpty();

        $offers = app(OfferRepositoryContract::class)->liveOffersQuery(
            [
                'search' => $valid ? $this->search : '',
                'business_type' => $this->businessType,
                'deal' => $valid ? $this->deal : '',
            ],
            $valid ? $this->sort : 'featured',
            $audience->sellerIds(),
            IstDate::now(),
        )->paginate(self::PER_PAGE);

        return view('customer::offer.list', [
            'offers' => $offers,
            'categories' => app(CatalogRepositoryContract::class)->activeBusinessTypes(),
            // A type under another one, as Lodging, shows as the button it is under.
            'chosenType' => BusinessType::tryFrom($this->businessType)?->shownAs()->value,
            'deals' => OfferRepositoryContract::DEALS,
            'sorts' => OfferRepositoryContract::SORTS,
            'audience' => $audience,
            'pincode' => $audience->pincode(),
        ]);
    }
}
