<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The one rule for which sidebar link is highlighted, shared by both panels:
 * exactly one link, the most specific match for the request.
 *
 * A link with `params` (a filtered list such as Pending Approvals) matches its
 * own route only while the URL carries every one of those params, and then
 * beats the plain link to the same screen. Any other link matches its `active`
 * route patterns. A group is marked when it holds the chosen link, or on its
 * own when the screen has no link (a detail page). On a filtered or paged list
 * public/assets/js/zooneone-sidebar.js follows the URL by the same rule.
 */
final class ActiveMenuLink
{
    /**
     * @param  list<array<string, mixed>>  $menu
     * @return list<array<string, mixed>> The same menu, each item and child with `isActive`.
     */
    public function mark(array $menu, Request $request): array
    {
        [$chosenItem, $chosenChild] = $this->choose($menu, $request);

        foreach ($menu as $index => $item) {
            $menu[$index]['isActive'] = $index === $chosenItem;

            foreach ($item['children'] ?? [] as $childIndex => $child) {
                $menu[$index]['children'][$childIndex]['isActive'] = $index === $chosenItem && $childIndex === $chosenChild;
            }
        }

        return $menu;
    }

    /** @return array{0: ?int, 1: ?int} The item's index, and its child's when the link is in a group. */
    private function choose(array $menu, Request $request): array
    {
        $best = [null, null];
        $bestScore = -1;

        foreach ($menu as $index => $item) {
            $links = empty($item['children']) ? [$item] : $item['children'];

            foreach ($links as $childIndex => $link) {
                $score = $this->score($link, $request);

                if ($score > $bestScore) {
                    $best = [$index, empty($item['children']) ? null : $childIndex];
                    $bestScore = $score;
                }
            }
        }

        if ($bestScore >= 0) {
            return $best;
        }

        // A screen with no link of its own still keeps its group open.
        foreach ($menu as $index => $item) {
            if ($this->matchesPatterns($item, $request)) {
                return [$index, null];
            }
        }

        return $best;
    }

    /** -1 for no match, 0 for a plain match, else how many params matched. */
    private function score(array $link, Request $request): int
    {
        $params = array_filter(explode('&', http_build_query($link['params'] ?? [])));

        if ($params === []) {
            return $this->matchesPatterns($link, $request) ? 0 : -1;
        }

        $query = explode('&', http_build_query($request->query()));

        return $request->routeIs($link['route']) && array_diff($params, $query) === [] ? count($params) : -1;
    }

    private function matchesPatterns(array $link, Request $request): bool
    {
        return isset($link['active']) && $request->routeIs(...(array) $link['active']);
    }
}
