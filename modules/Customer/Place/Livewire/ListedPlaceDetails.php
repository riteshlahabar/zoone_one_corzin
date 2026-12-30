<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Livewire;

use App\Models\Place;
use App\Models\PlaceWeeklyHour;
use App\Places\NearbyListing;
use App\Places\TypePages;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\Haversine;
use App\Support\CustomerLocation;
use App\Support\DistanceLabel;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Place\Support\PlacePins;

/**
 * `/places/listed/{id}` — a nearby place the admin added.
 *
 * Public data. A place that is inactive, missing or in a switched-off category
 * is a 404, looked up again on every render, so one switched off mid-visit
 * stops being readable at once.
 */
#[Layout('customer::layouts.app')]
final class ListedPlaceDetails extends Component
{
    public const TABS = ['overview' => 'Overview', 'hours' => 'Opening hours'];

    #[Locked]
    public int $placeId = 0;

    public string $tab = 'overview';

    public function mount(int $id): void
    {
        $this->placeId = $id;

        $place = app(PlaceRepositoryContract::class)->findListed($id) ?? abort(404);
        $page = TypePages::ownPageOfPlace($place);

        // A petrol pump and a market yard trader have a page of their own.
        if ($page !== null) {
            $this->redirect($page);
        }
    }

    public function showTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'overview';
    }

    public function render(): View
    {
        $place = app(PlaceRepositoryContract::class)->findListed($this->placeId) ?? abort(404);
        $location = app(CustomerLocation::class);
        $gps = $location->gps();
        $point = $gps ?? $location->point();

        return view('customer::place.listed', [
            'place' => $place,
            'distance' => DistanceLabel::for($point === null ? null
                : Haversine::kilometres((float) $point->lat, (float) $point->lng, $place->lat, $place->lng)),
            'open' => $place->isOpenNow(),
            'openNote' => $this->openNote($place),
            'pins' => PlacePins::forPlace($place),
            'related' => app(NearbyListing::class)->alsoNear($place, $location->pincode(), 3, $gps),
            // Without a chosen pincode "related" is measured from the place itself.
            'hasPincode' => $location->isSet(),
        ])->title($place->name.' | Nearby Places');
    }

    /** "Closes at 09:00 PM", "Open 24 hours", "Today 09:00 AM – 09:00 PM" or "Closed today"; null without hours. */
    private function openNote(Place $place): ?string
    {
        $hours = $place->tradingHours();

        if ($hours === null) {
            return null;
        }

        $today = $hours->todayLabel();

        return match (true) {
            $today === PlaceWeeklyHour::ALL_DAY, $today === 'Closed today' && ! $hours->isOpen() => $today,
            $hours->isOpen() => 'Closes at '.$hours->closesAtLabel(),
            default => 'Today '.$today,
        };
    }
}
