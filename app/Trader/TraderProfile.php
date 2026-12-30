<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\TradeBuyer;
use App\Models\Category;
use App\Models\Place;
use App\Models\PlacePhoto;
use App\Models\Seller;
use App\Models\TraderDetail;
use App\Places\PlaceContact;
use App\Support\PlacePhotoUrl;
use App\Support\StoreAddress;
use App\Support\TradingHours;

/**
 * One trader as customers see it: an approved store, or a place the admin
 * added. Both answer the same questions here, so the list and the page need
 * not know which it is. What was not filled in is null or empty and is left
 * out by the views. The texts were typed by people: views echo them escaped.
 */
final readonly class TraderProfile
{
    /** @param  ?TraderDetail  $detail  null for a trader who has not filled in the details yet; with dealsIn */
    public function __construct(private Seller|Place $trader, public ?TraderDetail $detail) {}

    public static function ownerOf(Seller|Place $trader): TraderOwner
    {
        return $trader instanceof Seller ? TraderOwner::store((int) $trader->id) : TraderOwner::place((int) $trader->id);
    }

    public function owner(): TraderOwner
    {
        return self::ownerOf($this->trader);
    }

    /** A store and a place can share an id, so the kind is part of the key. */
    public function key(): string
    {
        return $this->owner()->key();
    }

    public function id(): int
    {
        return (int) $this->trader->id;
    }

    /** A store ZooneOne approved: verified, and it can be sent an enquiry. A place is neither. */
    public function isStore(): bool
    {
        return $this->trader instanceof Seller;
    }

    public function name(): string
    {
        return $this->trader instanceof Seller ? $this->trader->store_name : $this->trader->name;
    }

    /** What the seller or the admin wrote about it, as typed; null when nothing. */
    public function description(): ?string
    {
        $text = $this->trader instanceof Seller ? $this->trader->description : ($this->trader->about ?: $this->trader->short_description);

        return filled($text) ? (string) $text : null;
    }

    /** "Pune Market Yard", or the city without a market name. */
    public function marketOrCity(): ?string
    {
        return $this->detail?->market_name ?? ($this->trader->city ?: null);
    }

    /** "Pune Market Yard, Pune" */
    public function location(): string
    {
        return implode(', ', array_unique(array_filter([$this->detail?->market_name, $this->trader->city], filled(...))));
    }

    public function address(): string
    {
        return $this->trader instanceof Seller ? StoreAddress::line($this->trader) : $this->trader->fullAddress();
    }

    public function phone(): ?string
    {
        return $this->trader->phone ?: null;
    }

    public function tel(): ?string
    {
        return PlaceContact::tel($this->trader->phone);
    }

    public function whatsapp(): ?string
    {
        return PlaceContact::whatsapp($this->trader instanceof Seller ? $this->detail?->whatsapp : $this->trader->whatsapp);
    }

    /** For a card. */
    public function smallImageUrl(): string
    {
        return $this->trader instanceof Seller
            ? $this->trader->smallCoverUrl() ?? $this->trader->smallLogoUrl() ?? asset(PlacePhotoUrl::PLACEHOLDER)
            : PlacePhotoUrl::smallOrPlaceholder($this->trader->image_path);
    }

    /** The square picture beside the name: a store's logo first. */
    public function brandImageUrl(): string
    {
        return $this->trader instanceof Seller ? $this->trader->smallLogoUrl() ?? $this->smallImageUrl() : $this->smallImageUrl();
    }

    /** @return list<string> the cover or main photo first; empty without any */
    public function photoUrls(): array
    {
        $urls = $this->trader instanceof Seller
            ? [$this->trader->coverUrl(), ...array_map(fn (string $path): ?string => TraderPhoto::url($path, $this->owner()), $this->detail?->photos ?? [])]
            : [PlacePhotoUrl::for($this->trader->image_path), ...$this->trader->photos->map(fn (PlacePhoto $photo): ?string => PlacePhotoUrl::for($photo->path))];

        return array_values(array_unique(array_filter($urls)));
    }

    /** Null when the hours are not known. */
    public function hours(): ?TradingHours
    {
        return $this->trader->weeklyHours->isEmpty() ? null : $this->trader->tradingHours();
    }

    /** @return list<string> "Monday – Saturday · 06:00 AM – 06:00 PM": days with the same hours together; empty when not known */
    public function hoursLines(): array
    {
        $runs = [];

        foreach ($this->hours()?->week() ?? [] as $day) {
            $last = array_key_last($runs);

            if ($last !== null && $runs[$last]['label'] === $day['label']) {
                $runs[$last]['to'] = $day['day'];
            } else {
                $runs[] = ['from' => $day['day'], 'to' => $day['day'], 'label' => $day['label']];
            }
        }

        return array_map(fn (array $run): string => ($run['from'] === $run['to'] ? $run['from'] : $run['from'].' – '.$run['to']).' · '.$run['label'], $runs);
    }

    /** @return list<string> the subcategories it deals in; one switched off since is left out */
    public function dealsIn(): array
    {
        return $this->detail?->dealsIn->filter(fn (Category $category): bool => $category->is_active)->pluck('name')->values()->all() ?? [];
    }

    /** @return list<string> */
    public function supplies(): array
    {
        return $this->detail?->supplies_to?->map(fn (TradeBuyer $buyer): string => $buyer->label())->values()->all() ?? [];
    }
}
