<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Models\Item;
use DOMDocument;
use DOMElement;
use DOMXPath;

/** Reads the share icons (customer::engagement.share-button) of a storefront page as a browser would. */
trait ReadsShareIcons
{
    /**
     * The item's icon is on the page with its name and its own absolute
     * address, and never inside a link.
     */
    private function assertShareIcon(string $url, Item $item): void
    {
        $icons = $this->shareIcons($url, $item);
        $this->assertNotSame([], $icons, "No share icon for {$item->name} on {$url}");

        foreach ($icons as $icon) {
            $this->assertSame('button', $icon->nodeName);
            $this->assertSame($item->name, $icon->getAttribute('data-share-name'));
            $this->assertSame('Share '.$item->name, $icon->getAttribute('aria-label'));
            $this->assertSame('Share', $icon->getAttribute('title'));

            for ($parent = $icon->parentNode; $parent !== null; $parent = $parent->parentNode) {
                $this->assertNotContains($parent->nodeName, ['a', 'button'], "The icon is inside a link on {$url}");
            }
        }
    }

    private function assertNoShareIcon(string $url, Item $item): void
    {
        $this->assertSame([], $this->shareIcons($url, $item));
    }

    /** @return list<DOMElement> */
    private function shareIcons(string $url, Item $item): array
    {
        $page = new DOMDocument;
        // Html5 tags and Alpine's attributes are unknown to libxml.
        @$page->loadHTML('<?xml encoding="UTF-8">'.$this->get($url)->assertOk()->getContent());

        return array_values(array_filter(
            iterator_to_array((new DOMXPath($page))->query('//*[@data-share-url]')),
            static fn (DOMElement $icon): bool => $icon->getAttribute('data-share-url') === $item->publicUrl(),
        ));
    }
}
