<?php

declare(strict_types=1);

namespace App\Places;

/**
 * One public place from the outside map source, normalised.
 *
 * Every string is untrusted: views echo it with `{{ }}` only. `website` and
 * the attribution links are kept only when they are http(s) URLs, so they are
 * safe as an href. It lives for one request and is never stored (see
 * App\Places\Google\GooglePlacesSource for the rule).
 */
final class PublicPlace
{
    /**
     * @param  ?bool  $openNow  null when unknown or not asked for
     * @param  list<string>  $openingHours  one line per day
     * @param  list<array{name: string, url: ?string}>  $attributions  data providers that must be credited
     * @param  ?float  $distanceKm  from the customer's point, null without one
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly PlaceType $type,
        public readonly float $lat,
        public readonly float $lng,
        public readonly ?string $address = null,
        public readonly ?bool $openNow = null,
        public readonly array $openingHours = [],
        public readonly ?string $phone = null,
        public readonly ?string $website = null,
        public readonly array $attributions = [],
        public readonly ?float $distanceKm = null,
    ) {}

    public function withDistance(float $km): self
    {
        return new self(
            $this->id, $this->name, $this->type, $this->lat, $this->lng, $this->address, $this->openNow,
            $this->openingHours, $this->phone, $this->website, $this->attributions, $km,
        );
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

    public function directionsUrl(): string
    {
        return GoogleMapsLinks::directions($this->lat, $this->lng, $this->id);
    }

    public function googleMapsUrl(): string
    {
        return GoogleMapsLinks::place($this->id, $this->name);
    }

    /** The keyless Google Maps embed, centred on the pin. */
    public function mapEmbedUrl(): string
    {
        return GoogleMapsLinks::pointEmbed($this->lat, $this->lng);
    }

    /** The phone number reduced to what a tel: link may carry. */
    public function telLink(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->phone);

        return $digits === '' ? null : 'tel:'.$digits;
    }
}
