<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** Reads a card that opens its page wherever it is clicked (customer::shell.card-link-css) as a browser would. */
trait ReadsCardLinks
{
    /**
     * One link on the name covers the card; it holds no other control, and no second
     * Tab stop opens the same page. Book Now is a button, though a new tab opens its link.
     */
    private function assertOpens(string $url, DOMElement $card): void
    {
        $this->assertStringContainsString('card-opens', $card->getAttribute('class'));
        $this->assertFalse($card->hasAttribute('onclick'));

        $links = $this->find($card, './/h3/a[@class="card-link"]');
        $this->assertCount(1, $links);
        $this->assertSame($url, $links[0]->getAttribute('href'));
        $this->assertSame([], $this->find($card, './/a//a | .//a//button | .//button//a'));

        $stops = array_filter(
            $this->find($card, './/a[not(@tabindex="-1") and not(parent::div[@class="cardbtns"])]'),
            static fn (DOMElement $link): bool => $link->getAttribute('href') === $url,
        );
        $this->assertCount(1, $stops, 'Tab stops once for the page the card opens.');
    }

    /** @return list<string> what the card's other links and buttons say, in order; an icon's label */
    private function otherControls(DOMElement $card): array
    {
        return array_map(
            static fn (DOMElement $control): string => trim($control->textContent) ?: $control->getAttribute('aria-label'),
            $this->find($card, './/a[not(@class="card-link")] | .//button'),
        );
    }

    private function cardOf(string $url, string $name): DOMElement
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('.card-link:after{', $html, "The covering link has no style on {$url}");

        $page = new DOMDocument;
        // Html5 tags and Alpine's attributes are unknown to libxml.
        @$page->loadHTML('<?xml encoding="UTF-8">'.$html);
        $cards = $this->find($page->documentElement, '//article[.//h3[normalize-space()="'.$name.'"]]');
        $this->assertCount(1, $cards, "One card for {$name} on {$url}");

        return $cards[0];
    }

    /** @return list<DOMElement> */
    private function find(DOMElement $within, string $path): array
    {
        return array_values(iterator_to_array((new DOMXPath($within->ownerDocument))->query($path, $within)));
    }
}
