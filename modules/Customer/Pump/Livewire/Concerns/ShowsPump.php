<?php

declare(strict_types=1);

namespace Modules\Customer\Pump\Livewire\Concerns;

use App\Pump\PumpListing;
use App\Pump\PumpStation;
use App\Support\CustomerLocation;
use App\Support\NearbyPlace;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Modules\Customer\Place\Support\PlacePins;

/** What the page of a store and that of an admin's place have in common: tabs, map, other pumps. */
trait ShowsPump
{
    /** @var list<string> */
    private const TABS = ['facilities', 'overview', 'hours', 'reviews'];

    public string $tab = 'facilities';

    public function showTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : self::TABS[0];
    }

    /** The stars and the number of reviews are on the page too. */
    #[On('review-saved')]
    public function reviewSaved(): void {}

    /**
     * @param  list<array{large: string, small: string}>  $photos  the main one first
     * @param  array<string, mixed>  $data  what only one of the two pages has
     */
    private function page(PumpStation $pump, array $photos, array $data = []): View
    {
        $location = app(CustomerLocation::class);

        return view('customer::pump.details', [
            'pump' => $pump,
            'photos' => $photos,
            'pins' => $pump->isStore ? PlacePins::forStore(new NearbyPlace($pump->source, null, $pump->rating)) : PlacePins::forPlace($pump->source),
            'related' => app(PumpListing::class)->othersNear($pump, $location->pincode(), $location->gps(), 3),
            ...$data,
        ])->title($pump->name.' | Petrol Pumps');
    }
}
