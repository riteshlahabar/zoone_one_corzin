<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * Drops sidebar items whose route is not registered, then any parent left
 * with no children and any heading left with nothing under it — so an
 * unbuilt screen never appears as a dead link. The same for screens the
 * signed-in user may not open. Split out of SellerMenu.
 */
final class SellerMenuPruner
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @param  (Closure(string): bool)|null  $mayOpen  null keeps every registered route
     * @return list<array<string, mixed>>
     */
    public function prune(array $items, ?Closure $mayOpen = null): array
    {
        $shown = fn (string $route): bool => Route::has($route) && ($mayOpen === null || $mayOpen($route));
        $kept = [];

        foreach ($items as $item) {
            if (isset($item['heading'])) {
                $kept[] = $item;

                continue;
            }

            if (! empty($item['children'])) {
                $children = array_values(array_filter(
                    $item['children'],
                    fn (array $child) => $shown($child['route']),
                ));

                if ($children === []) {
                    continue;
                }

                $item['children'] = $children;
                $item['route'] ??= $children[0]['route'];
                $kept[] = $item;

                continue;
            }

            if ($shown($item['route'])) {
                $kept[] = $item;
            }
        }

        return $this->dropEmptyHeadings($kept);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function dropEmptyHeadings(array $items): array
    {
        $kept = [];
        $count = count($items);

        foreach ($items as $index => $item) {
            $isTrailingHeading = isset($item['heading'])
                && ($index + 1 >= $count || isset($items[$index + 1]['heading']));

            if (! $isTrailingHeading) {
                $kept[] = $item;
            }
        }

        return $kept;
    }
}
