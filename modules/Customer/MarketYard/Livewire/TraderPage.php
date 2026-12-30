<?php

declare(strict_types=1);

namespace Modules\Customer\MarketYard\Livewire;

use App\Enums\ProduceGrade;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\TraderListRepositoryContract;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Support\Review\OpenReviewSubject;
use App\Trader\TraderOwner;
use App\Trader\TraderProfile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Enquiry\Livewire\Concerns\SendsStoreEnquiry;

/**
 * `/market-yard/{id}` — a trader's store, and `/market-yard/listed/{id}` — a
 * trader the admin added (the route's `listed`).
 *
 * Public data. The trader is looked up as publicly listed on every render, so
 * one that is hidden or switched off mid-visit is a 404 at once. Only a store
 * can be sent an enquiry; an admin's entry has Call and WhatsApp.
 */
#[Layout('customer::layouts.app')]
final class TraderPage extends Component
{
    use SendsStoreEnquiry;
    use WithPagination;

    /** Four rows of the design's three cards. */
    public const PER_PAGE = 12;

    #[Locked]
    public int $traderId = 0;

    #[Locked]
    public bool $listed = false;

    public string $productSearch = '';

    public string $grade = '';

    public function mount(int $id, bool $listed = false): void
    {
        $this->traderId = $id;
        $this->listed = $listed;
        // Now, so one that is not listed is a 404 on arrival.
        $this->trader();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['productSearch', 'grade'], true)) {
            $this->resetPage();
        }
    }

    #[On('review-saved')]
    public function render(): View
    {
        $trader = $this->trader();
        $products = app(TraderProductRepositoryContract::class);
        $search = mb_substr($this->productSearch, 0, 80);

        return view('customer::market-yard.profile', [
            'trader' => $trader,
            'rating' => app(OpenReviewRepositoryContract::class)->rating($this->listed
                ? OpenReviewSubject::place($this->traderId) : OpenReviewSubject::store($this->traderId)),
            'productCount' => $products->shelf($trader->owner(), '', null)->count(),
            'products' => $products->shelf($trader->owner(), $search, ProduceGrade::tryFrom($this->grade))->paginate(self::PER_PAGE),
            'myEnquiry' => $this->listed ? null : $this->myEnquiry($this->traderId),
            ...$this->enquiryView(),
        ])->title($trader->name().' | Traders & Suppliers');
    }

    private function trader(): TraderProfile
    {
        return app(TraderListRepositoryContract::class)
            ->find($this->listed ? TraderOwner::place($this->traderId) : TraderOwner::store($this->traderId)) ?? abort(404);
    }

    /** Where a guest who pressed Send Enquiry comes back to after signing in. */
    private function enquiryReturnUrl(): string
    {
        return route('customer.trader', ['id' => $this->traderId]);
    }
}
