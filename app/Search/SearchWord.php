<?php

declare(strict_types=1);

namespace App\Search;

use App\Support\LikePattern;

/**
 * One word to look for, in the forms and synonyms that count as it.
 *
 * SQL and PHP ask in two steps: patterns() is the loose LIKE that fetches,
 * strengthIn() the exact rule that decides. A short word must start a word
 * ("tea" is not in "steam"), and one letter, or "ac" beside other words, must
 * be a whole one.
 */
final readonly class SearchWord
{
    public const START = 0;

    public const SYNONYM = 1;

    public const INSIDE = 2;

    private const INSIDE_LENGTH = 4;

    /**
     * @param  list<string>  $forms
     * @param  list<string>  $synonyms
     */
    public function __construct(
        public array $forms,
        public array $synonyms,
        private bool $wholeWord = false,
    ) {}

    /** How it is found in folded text: START, SYNONYM, INSIDE, or null when it is not. */
    public function strengthIn(string $text): ?int
    {
        $text = ' '.$text.' ';
        $end = $this->wholeWord ? ' ' : '';

        foreach ($this->forms as $form) {
            if (str_contains($text, ' '.$form.$end)) {
                return self::START;
            }
        }

        foreach ($this->synonyms as $synonym) {
            if (str_contains($text, ' '.$synonym)) {
                return self::SYNONYM;
            }
        }

        foreach ($this->forms as $form) {
            if (mb_strlen($form) >= self::INSIDE_LENGTH && str_contains($text, $form)) {
                return self::INSIDE;
            }
        }

        return null;
    }

    /** @return list<string> LIKE patterns, wildcards escaped, for bindings */
    public function patterns(): array
    {
        $needles = [...$this->forms, ...$this->synonyms];
        $patterns = [];

        foreach (array_unique($needles) as $needle) {
            // "clothing" is already found by "%cloth%".
            foreach ($needles as $other) {
                if ($other !== $needle && mb_strlen($other) >= self::INSIDE_LENGTH && str_contains($needle, $other)) {
                    continue 2;
                }
            }

            array_push($patterns, ...(mb_strlen($needle) >= self::INSIDE_LENGTH
                ? [LikePattern::contains($needle)]
                : [LikePattern::startsWith($needle), LikePattern::contains(' '.$needle)]));
        }

        return $patterns;
    }
}
