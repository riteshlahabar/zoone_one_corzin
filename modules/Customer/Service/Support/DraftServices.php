<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use App\Actions\Booking\Data\ChosenService;
use App\Booking\BundledService;
use App\Booking\ServiceBundle;
use App\Booking\ServiceBundler;
use App\Enums\ServiceLocation;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;

/** The services of a booking draft, read fresh from the catalog for the later booking steps. */
final class DraftServices
{
    public function __construct(
        private readonly BookingDraft $draft,
        private readonly ServiceRepositoryContract $services,
        private readonly ServiceBundler $bundler,
    ) {}

    /** @return array{bundle: ServiceBundle, gone: list<string>} what can be booked now, and the names of what no longer can */
    public function read(Item $service): array
    {
        $package = $service->packages->firstWhere('id', $this->draft->packageId($service->id)) ?? $service->packages->first();
        $location = $this->draft->location($service->id) ?? ServiceLocation::AtCustomer;
        $others = $this->draft->others($service->id);
        $ofShop = $others === [] ? collect() : $this->services->othersOfShop($service)->keyBy('id');
        $bundled = [new BundledService($service, $package)];
        $gone = [];

        foreach ($others as $other) {
            $extra = $ofShop->get($other['service_id']);
            $chosen = $extra?->packages->firstWhere('id', $other['package_id']);

            if ($chosen === null || $this->bundler->problem($service, $extra, $location) !== null) {
                $gone[] = $other['name'];

                continue;
            }

            $bundled[] = new BundledService($extra, $chosen);
        }

        return ['bundle' => new ServiceBundle($bundled), 'gone' => $gone];
    }

    /** @return list<ChosenService> everything that was added, for PlaceBookingAction to check again */
    public function others(int $serviceId): array
    {
        return array_map(fn (array $other): ChosenService => new ChosenService(
            (int) $other['service_id'],
            (int) $other['package_id'],
            array_map('strval', $other['answers']),
        ), $this->draft->others($serviceId));
    }
}
