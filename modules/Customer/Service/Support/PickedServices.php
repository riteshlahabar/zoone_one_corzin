<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use App\Booking\BundledService;
use App\Booking\ServiceBundle;
use App\Booking\ServiceBundler;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\PriceTag;

/**
 * The services added at a shop (ShopPicks), read fresh from the catalog, and
 * the booking page opened with them. ServiceBundler says which may go
 * together.
 */
final class PickedServices
{
    public const GONE = 'That service can no longer be booked.';

    public const EXPIRED = 'Your added services were not kept, because it has been a while. Please add them again.';

    public function __construct(
        private readonly ShopPicks $picks,
        private readonly ServiceRepositoryContract $services,
        private readonly ServiceBundler $bundler,
        private readonly BookingDraft $draft,
    ) {}

    /**
     * What is added at this shop, in the order it was added. One that can no
     * longer be booked, or no longer together with the others, is taken out.
     *
     * @param  ?int  $adding  one more to add; the id comes from the browser
     * @return array{services: list<Item>, said: list<string>} and what the customer has to be told
     */
    public function read(int $shopId, ?int $adding = null): array
    {
        $said = $this->picks->hasExpired($shopId) ? [self::EXPIRED] : [];
        $names = $this->picks->of($shopId);
        $ids = array_keys($names + ($adding === null ? [] : [$adding => '']));
        $found = $ids === [] ? collect() : $this->services->findInShop($shopId, $ids);
        $kept = [];

        foreach ($ids as $id) {
            $service = $found->get($id);
            $problem = $service === null ? 'It can no longer be booked.' : $this->bundler->problemBeforePlace($kept, $service);

            if ($problem === null) {
                $kept[] = $service;
            } elseif (isset($names[$id])) {
                $said[] = "“{$names[$id]}” was removed. {$problem}";
            } else {
                // Another shop's service, a product and a draft are refused in the same words.
                $said[] = $service === null ? self::GONE : "“{$service->name}” cannot be added. {$problem}";
            }
        }

        $this->picks->keep($shopId, $names, array_column($kept, 'name', 'id'));

        return ['services' => $kept, 'said' => $said];
    }

    /**
     * Added on a card outside the shop's page. The shop is the service's own,
     * and its page, opened next, shows the list and says what went wrong.
     *
     * @return ?int the shop whose page to open; null when it cannot be booked any more
     */
    public function addAtItsShop(int $serviceId): ?int
    {
        $shopId = $this->shopOf($serviceId);

        if ($shopId !== null) {
            $this->picks->leaveNote($shopId, $this->read($shopId, $serviceId)['said']);
        }

        return $shopId;
    }

    /** The shop of a service that can be booked now, or null. */
    public function shopOf(int $serviceId): ?int
    {
        $service = $this->services->findPublicService($serviceId);

        return $service === null ? null : (int) $service->seller_id;
    }

    /**
     * The cheapest package of each, as the booking page starts with.
     *
     * @param  non-empty-list<Item>  $services
     */
    public function bundle(array $services): ServiceBundle
    {
        return new ServiceBundle(array_map(
            fn (Item $service): BundledService => new BundledService($service, $service->packages->first()),
            $services,
        ));
    }

    /** "From" before its price: another package, or the job itself, may cost more. */
    public function startsFrom(Item $service): bool
    {
        return $service->packages->count() > 1 || PriceTag::forService($service)->from;
    }

    /**
     * Fills the booking draft of the first service with exactly these. An
     * older draft of it loses the services added then; the package, answers,
     * address, notes and time the customer chose stay, and are checked again
     * by the booking pages.
     *
     * @param  non-empty-list<Item>  $services
     * @return int the service whose booking page to open
     */
    public function openBooking(int $shopId, array $services): int
    {
        $first = (int) $services[0]->id;
        $places = $this->bundler->commonPlaces($services);
        $place = $this->draft->location($first);
        $before = array_column($this->draft->others($first), null, 'service_id');

        $this->draft->merge($first, [
            // A place that suits them all, or the booking page would take one out again.
            'location' => (in_array($place, $places, true) ? $place : $places[0] ?? null)?->value,
            'others' => array_map(fn (Item $other): array => [
                'service_id' => (int) $other->id,
                'package_id' => (int) ($before[$other->id]['package_id'] ?? $other->packages->first()->id),
                'name' => (string) $other->name,
                'answers' => $before[$other->id]['answers'] ?? [],
            ], array_slice($services, 1)),
        ]);
        $this->picks->openedIn($shopId, $first);

        return $first;
    }

    /** One service alone: what was added to its draft before is left out, and the shop's list stays as it is. */
    public function openAlone(int $shopId, int $serviceId): void
    {
        if ($this->draft->others($serviceId) !== []) {
            $this->draft->merge($serviceId, ['others' => []]);
        }

        $this->picks->openedIn($shopId, null);
    }
}
