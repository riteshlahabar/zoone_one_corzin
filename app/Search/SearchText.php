<?php

declare(strict_types=1);

namespace App\Search;

use Normalizer;

/** Text made comparable: what is typed and what is stored go through the same fold(). */
final class SearchText
{
    /** Lower case, Latin accents dropped, everything but letters and digits turned into single spaces. */
    public static function fold(string $text): string
    {
        $text = mb_strtolower(mb_scrub($text));
        $text = Normalizer::normalize($text, Normalizer::FORM_D) ?: $text;
        // Accents, then emoji selectors and the invisible joiners.
        $text = (string) preg_replace(['/(?<=\p{Latin})[\x{0300}-\x{036F}]+/u', '/[\x{FE00}-\x{FE0F}\x{20D0}-\x{20FF}\x{200B}-\x{200D}]+/u'], '', $text);
        $text = Normalizer::normalize($text, Normalizer::FORM_C) ?: $text;
        $text = (string) preg_replace("/['\x{2019}]s\\b/u", '', $text);

        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $text));
    }

    /** Several texts as one, kept apart so a phrase never runs from one into the next. */
    public static function join(?string ...$texts): string
    {
        return implode(' | ', array_filter(array_map(fn (?string $text): string => self::fold((string) $text), $texts)));
    }

    /** @return list<string> */
    public static function tokens(string $text): array
    {
        $folded = self::fold($text);

        return $folded === '' ? [] : explode(' ', $folded);
    }

    /**
     * An English word and its simpler forms: "sarees" also as "saree",
     * "groceries" as "grocery", "repairing" as "repair". The typed word is first.
     * "dsouza" is also "d souza", which is how fold() reads the stored "D'Souza".
     *
     * @return list<string>
     */
    public static function forms(string $word): array
    {
        $forms = [$word];

        if (preg_match('/^[a-z]{4,}$/', $word) === 1) {
            $forms[] = match (true) {
                strlen($word) > 4 && str_ends_with($word, 'ies') => substr($word, 0, -3).'y',
                preg_match('/(ss|x|z|ch|sh)es$/', $word) === 1 => substr($word, 0, -2),
                str_ends_with($word, 's') && preg_match('/(ss|us|is)$/', $word) !== 1 => substr($word, 0, -1),
                strlen($word) >= 7 && str_ends_with($word, 'ing') => substr($word, 0, -3),
                default => $word,
            };

            // "grocery" is not part of "groceries", so its plural stem is a form too.
            if (preg_match('/[^aeiou]y$/', $forms[1]) === 1) {
                $forms[] = substr($forms[1], 0, -1).'ies';
            }
        }

        if (preg_match('/^[dol][a-z]{4,}$/', $word) === 1) {
            $forms[] = $word[0].' '.substr($word, 1);
        }

        return array_values(array_unique($forms));
    }
}
