<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking\Concerns;

use App\Models\Item;
use App\Models\Review;
use App\Models\Seller;
use DOMDocument;
use DOMElement;
use Tests\Smoke\Concerns\ReadsCardLinks;

/**
 * The service cards of /services and /services/category/{category} as a
 * browser reads them. Needs BuildsAServiceProvider and BooksSeveralServices.
 */
trait ReadsServiceCards
{
    use ReadsCardLinks;

    /** @return list<DOMElement> every card, in the page's order */
    private function cardsIn(string $html): array
    {
        $page = new DOMDocument;
        // Html5 tags and Alpine's attributes are unknown to libxml.
        @$page->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>');

        return $this->find($page->documentElement, '//article[contains(@class, "card-opens")]');
    }

    /** @return list<string> the services' names, in the page's order */
    private function namesIn(string $html): array
    {
        return array_map(fn (DOMElement $card): string => trim($this->find($card, './/h3')[0]->textContent), $this->cardsIn($html));
    }

    /** @return list<string> the pages each card opens, in the page's order */
    private function linksIn(string $html): array
    {
        return array_map(fn (DOMElement $card): string => $this->find($card, './/a[@class="card-link"]')[0]->getAttribute('href'), $this->cardsIn($html));
    }

    private function servicesPage(): string
    {
        return route('customer.services');
    }

    private function categoryPage(): string
    {
        return route('customer.services.category', ['category' => 'home-cleaning']);
    }

    /** A bookable service whose card says "From ₹$price"; its only package costs ₹900. */
    private function priced(string $name, string $price, ?Seller $shop = null): Item
    {
        $service = $this->addService($name, $this->serviceCategory, 0, $shop);
        $service->forceFill(['selling_price' => $price])->save();
        $this->addPackage($service, 'Only', '900', 30, 30);

        return $service;
    }

    private function rate(Seller $shop, int $stars, string $status = 'published'): void
    {
        (new Review)->forceFill([
            'customer_id' => $this->customer->id, 'seller_id' => $shop->id, 'rating' => $stars, 'body' => 'As said.', 'status' => $status,
        ])->save();
    }
}
