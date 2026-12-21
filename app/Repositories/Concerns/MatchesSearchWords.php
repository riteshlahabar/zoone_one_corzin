<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Search\SearchQuery;
use App\Search\SearchWord;
use App\Support\LikePattern;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The search words as SQL: bound LIKEs with their wildcards escaped, joined by
 * OR into the query given. Shared by `/search` and the listings' own search boxes.
 */
trait MatchesSearchWords
{
    private function orWhereWord(Builder $any, string $column, SearchWord $word): Builder
    {
        foreach ($word->patterns() as $pattern) {
            $any->orWhere($column, 'like', $pattern);
        }

        return $any;
    }

    /**
     * A listing's search box: every word must be found. Text with no letter or
     * digit in it, such as "%", is looked for as typed; "near me" alone narrows nothing.
     *
     * @param  list<string>  $columns
     * @param  ?Closure(Builder, Closure(Builder, string): Builder): mixed  $also  more places to look, each through the
     *                                                                             second argument, called with a query and a column
     */
    private function whereEveryWord(Builder $query, string $text, array $columns, ?Closure $also = null): void
    {
        $search = SearchQuery::fromText($text);
        $words = $search->words;

        if ($words === [] && $search->nearMe) {
            return;
        }

        $typed = LikePattern::contains(trim($text));
        $matchers = $words === []
            ? [fn (Builder $any, string $column): Builder => $any->orWhere($column, 'like', $typed)]
            : array_map(fn (SearchWord $word): Closure => fn (Builder $any, string $column): Builder => $this->orWhereWord($any, $column, $word), $words);

        foreach ($matchers as $match) {
            $query->where(function (Builder $any) use ($match, $columns, $also): void {
                foreach ($columns as $column) {
                    $match($any, $column);
                }

                if ($also !== null) {
                    $also($any, $match);
                }
            });
        }
    }
}
