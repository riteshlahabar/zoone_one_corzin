<?php

declare(strict_types=1);

namespace App\Booking;

use App\Enums\ServiceLocation;
use App\Support\Money;
use App\Support\ServiceDuration;

/**
 * The services one booking is made of, usually just one. They are done one
 * after another in one visit: the times and prices add up, and the visit fee
 * is charged once, the highest of them. ServiceBundler decides what may go
 * together; the booking steps and PlaceBookingAction read their totals here,
 * so they can never disagree.
 */
final readonly class ServiceBundle
{
    /** One booking holds at most this many services. */
    public const MAX_SERVICES = 10;

    /** The width of service_name and package_name on `bookings`. */
    private const NAME_LENGTH = 150;

    /** @param non-empty-list<BundledService> $services the one the customer opened comes first */
    public function __construct(public array $services) {}

    public function first(): BundledService
    {
        return $this->services[0];
    }

    public function hasSeveral(): bool
    {
        return count($this->services) > 1;
    }

    /** @return list<int> paise per service, same order */
    public function prices(): array
    {
        return array_map(fn (BundledService $s): int => $s->price()->toPaise(), $this->services);
    }

    public function price(): Money
    {
        return Money::fromPaise(array_sum($this->prices()));
    }

    /** Charged once, and only for a visit to the customer. */
    public function visitFee(ServiceLocation $location): Money
    {
        return $location === ServiceLocation::AtCustomer
            ? Money::fromPaise(max(array_map(fn (BundledService $s): int => (int) $s->service->visit_fee_paise, $this->services)))
            : Money::zero();
    }

    /** What the slot must have room for. */
    public function maxMinutes(): int
    {
        return array_sum(array_map(fn (BundledService $s): int => (int) $s->package->duration_max_minutes, $this->services));
    }

    public function minMinutes(): ?int
    {
        if (! $this->hasSeveral()) {
            return $this->first()->package->duration_min_minutes;
        }

        return array_sum(array_map(
            fn (BundledService $s): int => (int) ($s->package->duration_min_minutes ?? $s->package->duration_max_minutes),
            $this->services,
        ));
    }

    public function duration(): ServiceDuration
    {
        return new ServiceDuration($this->minMinutes(), $this->maxMinutes());
    }

    /** "Haircut + Facial", for the lists that show a booking on one line. */
    public function serviceName(): string
    {
        return $this->joined(array_map(fn (BundledService $s): string => (string) $s->service->name, $this->services));
    }

    public function packageName(): string
    {
        return $this->joined(array_map(fn (BundledService $s): string => (string) $s->package->name, $this->services));
    }

    /**
     * As many names as fit the column, then "+ 3 more".
     *
     * @param  non-empty-list<string>  $names
     */
    private function joined(array $names): string
    {
        $count = count($names);

        for ($shown = $count; $shown > 0; $shown--) {
            $more = $shown === $count ? '' : ' + '.($count - $shown).' more';
            $text = implode(' + ', array_slice($names, 0, $shown)).$more;

            if (mb_strlen($text) <= self::NAME_LENGTH) {
                return $text;
            }
        }

        return mb_substr($names[0], 0, self::NAME_LENGTH - mb_strlen($more)).$more;
    }
}
