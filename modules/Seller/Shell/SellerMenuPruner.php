<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use Illuminate\Support\Facades\Route;

/**
 * Drops sidebar items whose route is not registered, then any parent left
 * with no children and any heading left with nothing under it — so an
 * unbuilt screen never appears as a dead link. Split out of SellerMenu.
 */
final class SellerMenuPruner
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function prune(array $items): array
    {
        $kept = [];

        foreach ($items as $item) {
            if (isset($item['heading'])) {
                $kept[] = $item;

                continue;
            }

            if (! empty($item['children'])) {
                $children = array_values(array_filter(
                    $item['children'],
                    fn (array $child) => Route::has($child['route']),
                ));

                if ($children === []) {
                    continue;
                }

                $item['children'] = $children;
                $item['route'] ??= $children[0]['route'];
                $kept[] = $item;

                continue;
            }

            if (Route::has($item['route'])) {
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
