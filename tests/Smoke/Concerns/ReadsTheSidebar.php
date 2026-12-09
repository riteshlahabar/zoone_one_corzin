<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

/**
 * Reads which sidebar links the server marked active (data-zo-active) on a
 * rendered panel page. Cuba's own JS only matches the URL exactly, so on an
 * edit or detail screen this server-side mark is what keeps the menu open.
 */
trait ReadsTheSidebar
{
    /** @return list<string> the visible label of every link marked active */
    private function activeSidebarLabels(string $html): array
    {
        preg_match_all('/<a\b[^>]*\bdata-zo-active\b[^>]*>(.*?)<\/a>/s', $html, $matches);

        return array_map(
            fn (string $inner): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($inner))),
            $matches[1],
        );
    }

    /** True when some active label starts with $label (a badge may follow it). */
    private function sidebarMarksActive(string $html, string $label): bool
    {
        foreach ($this->activeSidebarLabels($html) as $active) {
            if ($active === $label || str_starts_with($active, $label.' ')) {
                return true;
            }
        }

        return false;
    }
}
