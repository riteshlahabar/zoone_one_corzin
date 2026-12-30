<?php

declare(strict_types=1);

namespace App\Pump;

use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;
use App\Enums\PumpFuelFamily;
use App\Enums\PumpFuelType;
use App\Models\PumpCharger;
use App\Models\PumpFacility;
use App\Models\PumpFuel;
use App\Support\IstDate;
use Illuminate\Support\Collection;

/** What one petrol pump offers customers: its active fuel prices, EV chargers and facilities, in display order. */
final readonly class PumpOffer
{
    /**
     * @param  Collection<int, PumpFuel>  $fuels
     * @param  Collection<int, PumpCharger>  $chargers
     * @param  Collection<int, PumpFacility>  $facilities
     */
    private function __construct(
        public Collection $fuels,
        public Collection $chargers,
        public Collection $facilities,
    ) {}

    /**
     * @param  iterable<PumpFuel>  $fuels  active ones only, as the other two
     * @param  iterable<PumpCharger>  $chargers
     * @param  iterable<PumpFacility>  $facilities
     */
    public static function of(iterable $fuels, iterable $chargers, iterable $facilities): self
    {
        $fuelOrder = array_flip(PumpFuelType::values());
        $facilityOrder = array_flip(PumpFacilityType::values());

        return new self(
            collect($fuels)->sortBy(fn (PumpFuel $row): int => $fuelOrder[$row->fuel->value])->values(),
            collect($chargers)->sortBy(fn (PumpCharger $row): array => [$row->type->value, $row->power_kw, $row->id])->values(),
            collect($facilities)->sortBy(fn (PumpFacility $row): int => $facilityOrder[$row->facility->value])->values(),
        );
    }

    /** @return Collection<int, PumpFuel> what can be bought now */
    public function fuelsForSale(): Collection
    {
        return $this->fuels->where('is_available', true)->values();
    }

    /** @return Collection<int, PumpFuel> */
    public function fuelsOf(PumpFuelFamily $family): Collection
    {
        return $this->fuels->filter(fn (PumpFuel $row): bool => $row->fuel->family() === $family)->values();
    }

    /** @return Collection<int, PumpCharger> */
    public function chargersInUse(): Collection
    {
        return $this->chargers->where('is_available', true)->values();
    }

    /** @return Collection<int, PumpFacility> */
    public function facilitiesAvailable(): Collection
    {
        return $this->facilities->filter(fn (PumpFacility $row): bool => $row->status === PumpFacilityStatus::Available)->values();
    }

    public function hasFacility(PumpFacilityType $type): bool
    {
        return $this->facilitiesAvailable()->contains(fn (PumpFacility $row): bool => $row->facility === $type);
    }

    /** Petrol, Diesel, CNG or EV charging, to be had now. */
    public function offers(PumpFuelFamily $family): bool
    {
        return $family === PumpFuelFamily::Ev
            ? $this->chargersInUse()->isNotEmpty()
            : $this->fuelsForSale()->contains(fn (PumpFuel $row): bool => $row->fuel->family() === $family);
    }

    /** @return list<PumpFuelFamily> */
    public function families(): array
    {
        return array_values(array_filter(PumpFuelFamily::cases(), $this->offers(...)));
    }

    /** "30/12/2026 06:00 AM", the last change of any price; null without prices. */
    public function pricedAt(): ?string
    {
        $latest = $this->fuels->max('priced_at');

        return $latest === null ? null : IstDate::dateTime($latest);
    }

    /** When the prices of one card changed: one time, or one for each fuel when they differ. */
    public function pricedAtOf(PumpFuelFamily $family): string
    {
        $times = $this->fuelsOf($family)->mapWithKeys(fn (PumpFuel $row): array => [$row->fuel->label() => IstDate::dateTime($row->priced_at)]);

        return $times->unique()->count() <= 1 ? 'Updated '.$times->first()
            : $times->map(fn (string $time, string $fuel): string => "{$fuel} updated {$time}")->implode(' · ');
    }
}
