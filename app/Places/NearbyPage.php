<?php

declare(strict_types=1);

namespace App\Places;

use App\Support\NearbyPlace;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * One page of a nearby list, and how far it had to look.
 *
 * @template TRow of NearbyEntry|NearbyPlace
 */
final readonly class NearbyPage
{
    /** A list measured from a pincode stops at this many, the nearest. */
    public const CAP = 200;

    /**
     * @param  LengthAwarePaginator<int, TRow>  $rows
     * @param  Collection<int, TRow>  $onMap  rows for the map, of this page and others
     * @param  bool  $capped  more were found than CAP
     * @param  ?float  $nearestKm  null when none has a distance
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public Collection $onMap,
        public NearbyReach $reach,
        public bool $capped = false,
        public ?float $nearestKm = null,
    ) {}

    /** @param  Collection<int, TRow>  $found  in list order, at most one more than CAP from each source */
    public static function cut(Collection $found, NearbyReach $reach, bool $capped, int $perPage, int $page): self
    {
        $total = $found->count();
        $page = self::clamp($page, $total, $perPage);

        return new self(
            new LengthAwarePaginator($found->forPage($page, $perPage)->values(), $total, $perPage, $page),
            $found, $reach, $capped, $found->min('distanceKm'),
        );
    }

    /** A page past the end, as after a filter narrowed the list, is the last one. */
    public static function clamp(int $page, int $total, int $perPage): int
    {
        return min(max(1, $page), max(1, (int) ceil($total / $perPage)));
    }
}
