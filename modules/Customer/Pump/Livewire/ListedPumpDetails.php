<?php

declare(strict_types=1);

namespace Modules\Customer\Pump\Livewire;

use App\Pump\PumpListing;
use App\Pump\PumpStation;
use App\Support\CustomerLocation;
use App\Support\PlacePhotoUrl;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * `/petrol-pumps/listed/{id}` — a petrol pump the admin added under Nearby
 * Places. Nobody would answer an enquiry, so it has Call and WhatsApp only. Any
 * id that is not an active place of this type is a 404.
 */
#[Layout('customer::layouts.app')]
final class ListedPumpDetails extends Component
{
    use Concerns\ShowsPump;

    #[Locked]
    public int $placeId = 0;

    public function mount(int $id): void
    {
        $this->placeId = $id;
        $this->pump();
    }

    public function render(): View
    {
        $pump = $this->pump();
        $photos = collect([$pump->source->image_path])->merge($pump->source->photos->pluck('path'))
            ->map(fn (?string $path): array => ['large' => PlacePhotoUrl::orPlaceholder($path), 'small' => PlacePhotoUrl::smallOrPlaceholder($path)])->all();

        return $this->page($pump, $photos);
    }

    private function pump(): PumpStation
    {
        $location = app(CustomerLocation::class);

        return app(PumpListing::class)->place($this->placeId, $location->pincode(), $location->gps()) ?? abort(404);
    }
}
