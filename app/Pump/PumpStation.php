<?php

declare(strict_types=1);

namespace App\Pump;

use App\Models\Place;
use App\Models\PlaceWeeklyHour;
use App\Models\Seller;
use App\Places\GoogleMapsLinks;
use App\Places\PlaceContact;
use App\Places\TypePages;
use App\Support\DistanceLabel;
use App\Support\NearbyPlace;
use App\Support\OpeningDay;
use App\Support\PlacePhotoUrl;
use App\Support\SellerRating;
use App\Support\StoreAddress;
use App\Support\TradingHours;

/**
 * One petrol pump as customers see it, on a card and on its page: an approved
 * store, or a place the admin added. Its texts were typed by people, so views
 * echo them with `{{ }}`.
 */
final readonly class PumpStation
{
    public bool $isStore;

    public int $id;

    public string $name;

    private function __construct(
        public Seller|Place $source,
        public PumpOffer $offer,
        public SellerRating $rating,
        public ?float $distanceKm,
        private bool $isRough = false,
    ) {
        $this->isStore = $source instanceof Seller;
        $this->id = (int) $source->id;
        $this->name = $this->isStore ? $source->store_name : $source->name;
    }

    public static function ofStore(NearbyPlace $row, PumpOffer $offer): self
    {
        return new self($row->store, $offer, $row->rating, $row->distanceKm, $row->isRough);
    }

    public static function ofPlace(Place $place, ?float $distanceKm, SellerRating $rating, PumpOffer $offer): self
    {
        return new self($place, $offer, $rating, $distanceKm);
    }

    public function key(): string
    {
        return PumpSpot::keyOf($this->isStore, $this->id);
    }

    public function url(): string
    {
        return (string) ($this->isStore ? TypePages::ownPageOf($this->source) : TypePages::ownPageOfPlace($this->source));
    }

    public function categoryLabel(): string
    {
        return $this->isStore ? (string) $this->source->category?->name : $this->source->categoryLabel();
    }

    public function description(): string
    {
        return trim((string) ($this->isStore ? $this->source->description : $this->source->short_description));
    }

    /** "Pimpri, Pune" */
    public function areaLabel(): string
    {
        $area = $this->isStore ? $this->source->address_line_2 : $this->source->area;

        return implode(', ', array_unique(array_filter([trim((string) $area), trim((string) $this->source->city)])));
    }

    public function address(): string
    {
        return $this->isStore ? StoreAddress::line($this->source) : $this->source->fullAddress();
    }

    public function distanceLabel(): ?string
    {
        return DistanceLabel::for($this->distanceKm, $this->isRough);
    }

    public function directionsUrl(): string
    {
        return $this->isStore ? $this->source->directionsUrl() : GoogleMapsLinks::directions($this->source->lat, $this->source->lng);
    }

    public function tel(): ?string
    {
        return PlaceContact::tel($this->source->phone);
    }

    /** Only an admin's place has one; a store is asked with an enquiry. */
    public function whatsapp(): ?string
    {
        return $this->isStore ? null : PlaceContact::whatsapp($this->source->whatsapp);
    }

    public function smallImageUrl(): string
    {
        return $this->isStore
            ? $this->source->smallCoverUrl() ?? asset(PlacePhotoUrl::PLACEHOLDER)
            : PlacePhotoUrl::smallOrPlaceholder($this->source->image_path);
    }

    /** Null when the hours are not known. */
    public function hours(): ?TradingHours
    {
        return $this->source->tradingHours();
    }

    /** Null when the hours are not known. */
    public function isOpenNow(): ?bool
    {
        return $this->source->isOpenNow();
    }

    /** Every day, all day. PumpStationRepository asks the same in SQL. */
    public function isAllDay(): bool
    {
        return $this->source->weeklyHours->filter(fn (OpeningDay $day): bool => ! $day->is_closed
            && str_starts_with((string) $day->opens_at, '00:00') && str_starts_with((string) $day->closes_at, '23:59'))->count() === 7;
    }

    /** "Open 24 hours", "06:00 AM – 11:00 PM" or "Closed today"; null without hours. */
    public function todayLabel(): ?string
    {
        $today = $this->hours()?->todayLabel();

        return $today !== null && $this->isAllDay() && ! str_starts_with($today, 'Closed') ? PlaceWeeklyHour::ALL_DAY : $today;
    }

    /** todayLabel() while it is shut or open all day, else "Closes at 11:00 PM"; null when the seller shut the store himself. */
    public function openNote(): ?string
    {
        $hours = $this->hours();
        $today = $this->todayLabel();

        return match (true) {
            $hours !== null && $hours->isOpen() && $this->isOpenNow() === false => null,
            $hours === null, $today === PlaceWeeklyHour::ALL_DAY, str_starts_with((string) $today, 'Closed') && ! $hours->isOpen() => $today,
            $hours->isOpen() => 'Closes at '.$hours->closesAtLabel(),
            default => 'Today '.$today,
        };
    }
}
