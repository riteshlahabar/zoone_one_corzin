<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Support;

use App\Enums\ServiceLocation;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;

/**
 * What the customer has chosen so far across the booking steps, held in the
 * session per service. Ids and choices only: PlaceBookingAction re-reads
 * every price and re-checks every id, so nothing here is trusted.
 */
final class BookingDraft
{
    private const KEY = 'booking_draft';

    public function __construct(private readonly Session $session) {}

    /** @return array{package_id?: int, location?: string, address_id?: ?int, answers?: array<int, string>, notes?: ?string, starts_at?: string, schedule_note?: ?string, coupon_code?: ?string, others?: list<array{service_id: int, package_id: int, name: string, answers: array<int, string>}>} */
    public function get(int $serviceId): array
    {
        $all = (array) $this->session->get(self::KEY, []);

        return (array) ($all[$serviceId] ?? []);
    }

    /** @param array<string, mixed> $values */
    public function merge(int $serviceId, array $values): void
    {
        // Only the latest service is kept, so an abandoned draft cannot pile up.
        $this->session->put(self::KEY, [$serviceId => [...$this->get($serviceId), ...$values]]);
    }

    public function forget(int $serviceId): void
    {
        $all = (array) $this->session->get(self::KEY, []);
        unset($all[$serviceId]);
        $this->session->put(self::KEY, $all);
    }

    public function packageId(int $serviceId): ?int
    {
        $id = $this->get($serviceId)['package_id'] ?? null;

        return $id === null ? null : (int) $id;
    }

    public function location(int $serviceId): ?ServiceLocation
    {
        return ServiceLocation::tryFrom((string) ($this->get($serviceId)['location'] ?? ''));
    }

    public function startsAt(int $serviceId): ?CarbonImmutable
    {
        $value = $this->get($serviceId)['starts_at'] ?? null;

        return $value === null ? null : CarbonImmutable::parse((string) $value);
    }

    /**
     * Further services of the same shop, to book in the same visit. The name
     * is kept only to say which one is gone.
     *
     * @return list<array{service_id: int, package_id: int, name: string, answers: array<int, string>}>
     */
    public function others(int $serviceId): array
    {
        return array_values((array) ($this->get($serviceId)['others'] ?? []));
    }

    /** Step one is done once a package and a location are chosen. */
    public function hasDetails(int $serviceId): bool
    {
        return $this->packageId($serviceId) !== null && $this->location($serviceId) !== null;
    }
}
