<?php

declare(strict_types=1);

namespace App\Search;

/**
 * Which candidates are shown and in what order.
 *
 * Only the rows matching the most words stay: all of them when any row does.
 * Then what reaches the customer, relevance (exact name, phrase, name,
 * category, the rest), the nearest, and the name. "Near me" with a known
 * distance puts the nearest before relevance, but only among the rows whose
 * name or category answers; the weaker matches still follow them.
 */
final class SearchRanker
{
    private const NAME = 1;

    private const CATEGORY = 2;

    private const OTHER = 3;

    private const AREA = 4;

    private const UNMATCHED = 100;

    /**
     * @param  iterable<SearchCandidate>  $candidates
     * @param  bool  $ownOnly  items: once some answer by themselves, leave out those found only by a
     *                         wider word or by their store ("saree" is not the rest of Fashion)
     * @return array{hits: list<SearchCandidate>, partial: bool} partial: no row matches every word
     */
    public static function rank(SearchQuery $query, iterable $candidates, bool $listWhole = false, bool $ownOnly = false): array
    {
        $scored = [];
        $most = 0;
        $measured = false;

        foreach ($candidates as $candidate) {
            [$matched, $score] = self::score($query, $candidate);

            if ($matched > 0 || $listWhole) {
                $scored[] = [$listWhole ? 0 : $matched, $score, $candidate];
                $most = max($most, $matched);
                $measured = $measured || $candidate->distanceKm !== null;
            }
        }

        if (! $listWhole) {
            $scored = array_values(array_filter($scored, fn (array $row): bool => $row[0] === $most));
            $own = $ownOnly ? array_values(array_filter($scored, fn (array $row): bool => self::answersItself($query, $row[2]))) : [];
            $scored = $own ?: $scored;
        }

        $keys = array_map(fn (array $row): array => self::key($row[1], $row[2], match (true) {
            ! $query->nearMe || ! $measured => null,
            default => $listWhole || self::isClose($query, $row[2]),
        }), $scored);
        array_multisort($keys, $scored);

        return [
            'hits' => array_column($scored, 2),
            'partial' => ! $listWhole && $scored !== [] && $most < count($query->words),
        ];
    }

    /** @return array{0: int, 1: int} words matched, and a score where less is better */
    private static function score(SearchQuery $query, SearchCandidate $candidate): array
    {
        $matched = $inArea = $sum = 0;

        foreach ($query->words as $word) {
            $best = null;

            foreach ([self::NAME => $candidate->name, self::CATEGORY => $candidate->category.' | '.$candidate->marketplace, self::OTHER => $candidate->other] as $field => $text) {
                $strength = $word->strengthIn($text);
                $best = $strength === null ? $best : min($best ?? PHP_INT_MAX, $field + $strength);
            }

            // A city also counts as the city when the name repeats it.
            if ($word->strengthIn($candidate->area) !== null) {
                $best ??= self::AREA;
                $inArea++;
            }

            if ($best !== null) {
                $matched++;
                $sum += $best;
            }
        }

        // "saree nashik" is not answered by a clinic in Nashik.
        if ($matched === 0 || ($matched === $inArea && $matched < count($query->words))) {
            return [0, self::UNMATCHED];
        }

        return [$matched, match (true) {
            $candidate->name === $query->phrase => 0,
            str_contains(' '.$candidate->name.' ', ' '.$query->phrase.' ') => 1,
            default => 1 + $sum,
        }];
    }

    /**
     * Each word is in the name or a category, not merely inside another word.
     * One that is only the address ("clothing nashik") says where, not what.
     */
    private static function isClose(SearchQuery $query, SearchCandidate $candidate): bool
    {
        $close = false;
        $named = $candidate->name.' | '.$candidate->category.' | '.$candidate->marketplace;

        foreach ($query->words as $word) {
            if (in_array($word->strengthIn($named), [SearchWord::START, SearchWord::SYNONYM], true)) {
                $close = true;
            } elseif ($word->strengthIn($candidate->area) === null) {
                return false;
            }
        }

        return $close;
    }

    /**
     * A word is in the item's own name or category, or names the marketplace
     * category itself: "food" is all of Food, not only the dish called "Seafood".
     */
    private static function answersItself(SearchQuery $query, SearchCandidate $candidate): bool
    {
        foreach ($query->words as $word) {
            if ($word->strengthIn($candidate->name.' | '.$candidate->category.' | '.$candidate->marketplace, broader: false) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  ?bool  $close  null: relevance before distance; else distance first, the close matches ahead
     * @return list<int|float|string>
     */
    private static function key(int $score, SearchCandidate $candidate, ?bool $close): array
    {
        $distance = $candidate->distanceKm ?? INF;

        return [
            $candidate->reaches ? 0 : 1,
            ...($close === null ? [0, $score, $distance] : [$close ? 0 : 1, $distance, $score]),
            'n'.$candidate->name,
            $candidate->id,
        ];
    }
}
