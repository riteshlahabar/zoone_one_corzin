<?php

declare(strict_types=1);

namespace App\Booking;

use App\Actions\Booking\Data\ChosenService;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;

/**
 * Which services may be booked together, read fresh from the catalog: all of
 * one shop, all bookable, all offered at the chosen place, each once. A
 * service priced on quotation is booked on its own, because the shop quotes
 * one booking with one price.
 */
final class ServiceBundler
{
    public const GONE = 'One of the services you added can no longer be booked. Please check your services.';

    public const QUOTATION_ALONE = 'This service is priced on quotation, so it is booked on its own.';

    public const ONE_PLACE = 'All services of one booking are done at one place.';

    public function __construct(private readonly ServiceRepositoryContract $services) {}

    /**
     * @param  list<ChosenService>  $others  what the customer added to it
     *
     * @throws BookingBlockedException
     */
    public function bundle(int $serviceId, int $packageId, array $others, ServiceLocation $location): ServiceBundle
    {
        $package = $this->services->findBookablePackage($serviceId, $packageId)
            ?? throw new BookingBlockedException('This package can no longer be booked.', 'package');
        /** @var Item $service */
        $service = $package->parent;

        if (! $this->isOffered($service, $location)) {
            throw new BookingBlockedException('This provider does not offer that service location.', 'location');
        }

        if (count($others) >= ServiceBundle::MAX_SERVICES) {
            throw new BookingBlockedException(self::tooMany(), 'moreServices');
        }

        $bundled = [new BundledService($service, $package)];
        $taken = [$serviceId];

        foreach ($others as $other) {
            $extra = $this->services->findBookablePackage($other->serviceId, $other->packageId);

            // Another shop's service is refused in the same words as one that is gone.
            if ($extra === null || (int) $extra->parent->seller_id !== (int) $service->seller_id) {
                throw new BookingBlockedException(self::GONE, 'moreServices');
            }

            if (in_array($other->serviceId, $taken, true)) {
                throw new BookingBlockedException("“{$extra->parent->name}” is already in this booking.", 'moreServices');
            }

            $problem = $this->problem($service, $extra->parent, $location);

            if ($problem !== null) {
                throw new BookingBlockedException("“{$extra->parent->name}” cannot be added. {$problem}", 'moreServices');
            }

            $taken[] = $other->serviceId;
            $bundled[] = new BundledService($extra->parent, $extra);
        }

        return new ServiceBundle($bundled);
    }

    /** Why another service of the same shop cannot join this one at this place; null when it can. */
    public function problem(Item $service, Item $other, ServiceLocation $location): ?string
    {
        return match (true) {
            $service->isQuotationOnly(), $other->isQuotationOnly() => self::QUOTATION_ALONE,
            ! $this->isOffered($other, $location) => match ($location) {
                ServiceLocation::AtCustomer => 'This service is not done at your location.',
                ServiceLocation::AtProvider => 'This service is not done at the provider location.',
                ServiceLocation::Online => 'This service is not done online.',
            },
            default => null,
        };
    }

    /**
     * The same while no place is chosen yet, as on the shop page: a service
     * can join these when at least one place suits them all.
     *
     * @param  list<Item>  $chosen
     */
    public function problemBeforePlace(array $chosen, Item $other): ?string
    {
        if ($other->isQuotationOnly()) {
            return self::QUOTATION_ALONE;
        }

        if ($chosen === []) {
            return null;
        }

        if (count($chosen) >= ServiceBundle::MAX_SERVICES) {
            return self::tooMany();
        }

        $problems = array_map(
            fn (ServiceLocation $place): ?string => $this->problem($chosen[0], $other, $place),
            $this->commonPlaces($chosen),
        );

        return in_array(null, $problems, true) ? null : implode(' ', [...$problems, self::ONE_PLACE]);
    }

    /**
     * Where all of these are done, in the order the booking page prefers.
     *
     * @param  list<Item>  $services
     * @return list<ServiceLocation>
     */
    public function commonPlaces(array $services): array
    {
        return array_values(array_filter(
            [ServiceLocation::Online, ServiceLocation::AtCustomer, ServiceLocation::AtProvider],
            fn (ServiceLocation $place): bool => collect($services)->every(fn (Item $service): bool => $this->isOffered($service, $place)),
        ));
    }

    public static function tooMany(): string
    {
        return 'One booking can have at most '.ServiceBundle::MAX_SERVICES.' services.';
    }

    private function isOffered(Item $service, ServiceLocation $location): bool
    {
        return match ($location) {
            ServiceLocation::AtCustomer => (bool) $service->serves_at_customer,
            ServiceLocation::AtProvider => (bool) $service->serves_at_provider,
            ServiceLocation::Online => (bool) $service->serves_online,
        };
    }
}
