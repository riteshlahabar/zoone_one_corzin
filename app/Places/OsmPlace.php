<?php

declare(strict_types=1);

namespace App\Places;

use Carbon\CarbonImmutable;

/**
 * One public place from OpenStreetMap, normalised.
 *
 * Every string here came from OSM and is untrusted: views echo it with
 * `{{ }}` only. `website` is kept only when it is an http(s) URL, so it is
 * safe as an href. The distance is from the customer's point, or null when
 * the place was looked up without one (the details page by id).
 */
final class OsmPlace
{
    public const OSM_TYPES = ['node', 'way', 'relation'];

    public function __construct(
        public readonly string $osmType,
        public readonly int $osmId,
        public readonly string $name,
        public readonly PlaceType $type,
        public readonly float $lat,
        public readonly float $lng,
        public readonly ?string $address = null,
        public readonly ?string $openingHours = null,
        public readonly ?string $phone = null,
        public readonly ?string $website = null,
        public readonly ?float $distanceKm = null,
    ) {}

    /** @param array<string, mixed> $row from toArray() — the cached form */
    public static function fromArray(array $row): self
    {
        return new self(
            (string) $row['osm_type'],
            (int) $row['osm_id'],
            (string) $row['name'],
            PlaceType::from((string) $row['type']),
            (float) $row['lat'],
            (float) $row['lng'],
            $row['address'] ?? null,
            $row['opening_hours'] ?? null,
            $row['phone'] ?? null,
            $row['website'] ?? null,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'osm_type' => $this->osmType,
            'osm_id' => $this->osmId,
            'name' => $this->name,
            'type' => $this->type->value,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'address' => $this->address,
            'opening_hours' => $this->openingHours,
            'phone' => $this->phone,
            'website' => $this->website,
        ];
    }

    public function withDistance(?float $km): self
    {
        return new self(
            $this->osmType, $this->osmId, $this->name, $this->type, $this->lat, $this->lng,
            $this->address, $this->openingHours, $this->phone, $this->website, $km,
        );
    }

    /** True / false when opening_hours is simple enough to read, null otherwise. */
    public function isOpenNow(): ?bool
    {
        return OpeningHours::isOpen($this->openingHours, CarbonImmutable::now());
    }

    /** "800 m" under a kilometre, "2.4 km" above it, null when unknown. */
    public function distanceLabel(): ?string
    {
        if ($this->distanceKm === null) {
            return null;
        }

        if ($this->distanceKm < 1.0) {
            return max(50, (int) (round($this->distanceKm * 20) * 50)).' m';
        }

        return number_format($this->distanceKm, 1).' km';
    }

    /** Google Maps directions to the pin. Coordinates only — no OSM text in the URL. */
    public function directionsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.$this->coordinates();
    }

    /** The keyless Google Maps embed, centred on the pin. */
    public function mapEmbedUrl(): string
    {
        return 'https://www.google.com/maps?q='.$this->coordinates().'&z=16&output=embed';
    }

    /** The phone number reduced to what a tel: link may carry. */
    public function telLink(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->phone);

        return $digits === '' ? null : 'tel:'.$digits;
    }

    private function coordinates(): string
    {
        return sprintf('%.6F,%.6F', $this->lat, $this->lng);
    }
}
