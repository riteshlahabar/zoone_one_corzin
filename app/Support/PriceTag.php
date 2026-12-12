<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ItemKind;
use App\Enums\ServicePriceType;
use App\Models\Item;

/**
 * The one way a listing's price is shown to customers (points 53, 56, 57):
 * the selling price, the original price struck through and the discount
 * when — and only when — there is a genuine one, "From" for a choice of
 * options or a starting-price service, and "Request Quote" instead of a
 * price for a quotation service.
 *
 * The discount is never stored: it is worked out here from one option's own
 * two prices (Item::discountPercent), so prices of different variations are
 * never mixed into a misleading figure.
 */
final readonly class PriceTag
{
    private function __construct(
        public ?Money $selling,
        public ?Money $original,
        public ?int $percentOff,
        public bool $from,
        public bool $quote,
    ) {}

    /** A product, food item or service as it appears on a card. */
    public static function for(Item $item): self
    {
        if ($item->kind === ItemKind::Service) {
            return self::forService($item);
        }

        // The cheapest option a customer can buy now; its own original price.
        $option = $item->sellableOptions()->sortBy('price_paise')->first() ?? $item;

        return self::fromOption($option, from: $item->hasVariants());
    }

    /** A service, or one of its packages, by its pricing type (decision #54). */
    public static function forService(Item $service, ?Item $package = null): self
    {
        $priced = $package ?? $service;

        return match ($service->price_type) {
            ServicePriceType::Quotation => new self(null, null, null, false, true),
            ServicePriceType::Fixed => self::fromOption($priced, from: false),
            // A starting price is a floor, not a deal: no struck-through figure.
            default => new self($priced->price(), null, null, true, false),
        };
    }

    /** One variation or option, as chosen on a detail page. */
    public static function forOption(Item $option): self
    {
        return self::fromOption($option, from: false);
    }

    private static function fromOption(Item $option, bool $from): self
    {
        $percent = $option->discountPercent();

        return new self(
            $option->price(),
            $percent === null ? null : $option->originalPrice(),
            $percent,
            $from,
            false,
        );
    }

    /** Plain text, for places that cannot hold markup (selects, alt text). */
    public function text(): string
    {
        if ($this->quote) {
            return 'Request Quote';
        }

        return ($this->from ? 'From ' : '').$this->selling?->format();
    }
}
