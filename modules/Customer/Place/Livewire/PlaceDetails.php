<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Support\NearbyPlace;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Shell\Concerns\ReadsCustomerLocation;

/**
 * `/places/{id}` — one place's details, map and "also nearby" strip.
 *
 * Same id rules as the store profile: mount() takes the scalar, the lookup
 * goes through findPubliclyListed() (APPROVED only) and anything else is
 * abort(404). It is re-resolved on every render so a place suspended
 * mid-session stops being readable at once.
 */
#[Layout('customer::layouts.app')]
final class PlaceDetails extends Component
{
    use ReadsCustomerLocation;

    public const TABS = ['overview' => 'Overview', 'hours' => 'Opening hours', 'reviews' => 'Reviews'];

    #[Locked]
    public int $placeId = 0;

    public string $tab = 'overview';

    public function mount(int $id): void
    {
        $this->placeId = $id;

        // Resolved now so a place that is not publicly listed 404s on arrival.
        $this->place();
    }

    public function showTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'overview';
    }

    public function render(): View
    {
        $place = $this->place();

        return view('customer::place.details', [
            'place' => $place,
            'store' => $place->store,
            'related' => app(NearbyPlaceRepositoryContract::class)
                ->alsoNearby($place->store, $this->locationPincode(), 3),
        ])->title($place->store->store_name.' | Nearby Places | ZOONE ONE');
    }

    private function place(): NearbyPlace
    {
        return app(NearbyPlaceRepositoryContract::class)->find($this->placeId, $this->locationPincode())
            ?? abort(404);
    }
}
