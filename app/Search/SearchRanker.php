<?php

declare(strict_types=1);

namespace App\Search;

/**
 * Which candidates are shown and in what order.
 *
 * Only the rows matching the most words stay: all of them when any row does.
 * Then what reaches the customer, relevance (exact name, phrase, name,
 * category, the rest), the nearest, and the name.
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
     * @return array{hits: list<SearchCandidate>, partial: bool} partial: no row matches every word
     */
    public static function rank(SearchQuery $query, iterable $candidates, bool $listWhole = false): array
    {
        $scored = [];
        $most = 0;

        foreach ($candidates as $candidate) {
            [$matched, $score] = self::score($query, $candidate);

            if ($matched > 0 || $listWhole) {
                $scored[] = [$listWhole ? 0 : $matched, $score, $candidate];
                $most = max($most, $matched);
            }
        }

        if (! $listWhole) {
            $scored = array_values(array_filter($scored, fn (array $row): bool => $row[0] === $most));
        }

        usort($scored, fn (array $a, array $b): int => self::key($a) <=> self::key($b));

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

            foreach ([self::NAME => $candidate->name, self::CATEGORY => $candidate->category, self::OTHER => $candidate->other] as $field => $text) {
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
     * @param  array{0: int, 1: int, 2: SearchCandidate}  $row
     * @return array{0: int, 1: int, 2: float, 3: string, 4: int}
     */
    private static function key(array $row): array
    {
        [, $score, $candidate] = $row;

        return [$candidate->reaches ? 0 : 1, $score, $candidate->distanceKm ?? INF, 'n'.$candidate->name, $candidate->id];
    }
}
