<?php

declare(strict_types=1);

namespace App\Search;

/**
 * What a shopper typed, understood: "Clothing Shop Near Me" is the word
 * "clothing", said to be near.
 *
 * "shop" and "service" only name a kind of result, so they are looked for
 * only when nothing else is left; that kind is then listed whole, the rows
 * with the word in their name first. The phrase keeps them, so the store
 * called "Manoj Mobile Shop" still comes before other mobile shops.
 */
final readonly class SearchQuery
{
    public const MAX_LENGTH = 80;

    public const MAX_WORDS = 6;

    /**
     * @param  list<SearchWord>  $words
     * @param  list<string>  $lists  result groups to list whole
     */
    private function __construct(
        public array $words,
        public string $phrase,
        public bool $nearMe,
        private array $lists,
    ) {}

    public static function fromText(string $text): self
    {
        $tokens = SearchText::tokens(mb_substr($text, 0, self::MAX_LENGTH));
        $named = array_values(array_diff($tokens, SearchVocabulary::NEAR));
        $rest = array_values(array_diff($named, SearchVocabulary::FILLER));
        $nearMe = count($named) < count($tokens);

        $generic = array_intersect_key(SearchVocabulary::GENERIC, array_flip($rest));
        $words = array_filter($rest, fn (string $t): bool => ! isset($generic[$t]) && mb_strlen($t) > 1);
        $lists = [];

        if ($words === []) {
            $lists = $generic === [] && $rest === [] && $nearMe ? ['store', 'service', 'place'] : array_values(array_unique($generic));
            $words = array_keys($generic) ?: $rest ?: ($nearMe ? [] : $tokens);
        }

        $words = array_slice(array_values(array_unique(array_map(strval(...), $words))), 0, self::MAX_WORDS);

        // One character says nothing: "' OR 1=1" is not a search for "1".
        if (count($words) === 1 && mb_strlen($words[0]) === 1) {
            $words = [];
        }

        return new self(
            array_map(fn (string $word): SearchWord => self::word($word, count($words) === 1, count($tokens) === 1), $words),
            implode(' ', $named),
            $nearMe,
            $lists,
        );
    }

    /** Every shop, service and place: what to offer when nothing was found. */
    public static function everything(): self
    {
        return new self([], '', true, ['store', 'service', 'place']);
    }

    public function listsWhole(string $group): bool
    {
        return in_array($group, $this->lists, true);
    }

    /** @param  bool  $typedAlone  nothing else was typed, so "ac" may start a longer word; in "ac service" it may not */
    private static function word(string $word, bool $alone, bool $typedAlone): SearchWord
    {
        $forms = SearchText::forms($word);
        $synonyms = SearchVocabulary::synonymsOf($forms);

        // Alone, "repair" must not bring in everything called a service.
        return new SearchWord(
            $forms,
            $alone ? array_values(array_diff($synonyms, array_keys(SearchVocabulary::GENERIC))) : $synonyms,
            mb_strlen($word) <= ($typedAlone ? 1 : 2),
        );
    }
}
