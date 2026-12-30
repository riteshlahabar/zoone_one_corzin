<?php

declare(strict_types=1);

namespace Modules\Customer\Pump\Livewire;

use App\Enums\PumpDetail;
use App\Models\PumpPhoto;
use App\Pump\PumpListing;
use App\Pump\PumpOwner;
use App\Pump\PumpStation;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\ItemPhotoUrl;
use App\Support\PlacePhotoUrl;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Enquiry\Livewire\Concerns\SendsStoreEnquiry;

/**
 * `/petrol-pumps/{id}` — an approved store of type Petrol Pump. Any other id
 * is a 404, looked up again on every render, so a store suspended mid-visit
 * stops being readable at once.
 */
#[Layout('customer::layouts.app')]
final class PumpDetails extends Component
{
    use Concerns\ShowsPump;
    use SendsStoreEnquiry;

    #[Locked]
    public int $storeId = 0;

    public function mount(int $id): void
    {
        $this->storeId = $id;
        $this->pump();
    }

    public function render(): View
    {
        $pump = $this->pump();

        return $this->page($pump, $this->photos($pump), [
            ...$this->enquiryView(),
            'myEnquiry' => $this->myEnquiry($this->storeId),
        ]);
    }

    private function enquiryReturnUrl(): string
    {
        return route('customer.pump', ['id' => $this->storeId]);
    }

    private function pump(): PumpStation
    {
        $location = app(CustomerLocation::class);

        return app(PumpListing::class)->store($this->storeId, $location->pincode(), $location->gps()) ?? abort(404);
    }

    /** @return list<array{large: string, small: string}> the cover, then the further photos that are switched on */
    private function photos(PumpStation $pump): array
    {
        $more = app(PumpDetailRepositoryContract::class)->rows(PumpDetail::Photo, PumpOwner::store($this->storeId))
            ->where('is_active', true)->orderBy('id')->get()
            ->map(fn (PumpPhoto $photo): array => ['large' => ItemPhotoUrl::for($photo->path), 'small' => ItemPhotoUrl::small($photo->path)])
            ->filter(fn (array $photo): bool => $photo['large'] !== null)
            ->map(fn (array $photo): array => ['large' => $photo['large'], 'small' => $photo['small'] ?? $photo['large']]);
        $cover = $pump->source->coverUrl();

        return collect($cover === null && $more->isNotEmpty() ? [] : [['large' => $cover ?? asset(PlacePhotoUrl::PLACEHOLDER), 'small' => $pump->smallImageUrl()]])
            ->concat($more)->values()->all();
    }
}
