<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

/** Fills {placeholders} in a message text, and finds the ones a text may not use. */
final class MessageText
{
    /** The longest message sent. */
    private const MAX_LENGTH = 1000;

    /** Where a value is cut; the shorter ones only when the message would be too long. */
    private const VALUE_LENGTHS = [200, 100, 40];

    /** @param  array<string, string>  $values */
    public static function render(string $template, array $values): string
    {
        $text = '';

        foreach (self::VALUE_LENGTHS as $length) {
            $text = self::fill($template, $values, $length);

            if (mb_strlen($text) <= self::MAX_LENGTH) {
                return $text;
            }
        }

        return self::cutBeforeLink($text, self::oneLine($values['link'] ?? ''));
    }

    /**
     * Placeholders in the text that this message cannot fill.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    public static function unknownPlaceholders(string $template, array $allowed): array
    {
        preg_match_all('/\{([^{}]*)\}/', $template, $matches);

        return array_values(array_unique(array_filter(
            $matches[1],
            fn (string $name): bool => ! in_array($name, $allowed, true),
        )));
    }

    /**
     * One line, no control or text-direction characters: a value can never
     * inject a new paragraph of text or turn the rest of it around.
     */
    public static function oneLine(string $value): string
    {
        return trim(preg_replace('/[\p{Cc}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $value) ?? '');
    }

    /**
     * A name with no value is left out: nobody is ever sent a {placeholder}.
     * The link is never cut, or it would not open.
     *
     * @param  array<string, string>  $values
     */
    private static function fill(string $template, array $values, int $length): string
    {
        $text = preg_replace_callback(
            '/\{([^{}]*)\}/',
            function (array $m) use ($values, $length): string {
                $value = self::oneLine($values[$m[1]] ?? '');

                return $m[1] === 'link' ? $value : mb_substr($value, 0, $length);
            },
            $template,
        ) ?? $template;

        return trim($text);
    }

    /** Still too long: the words go, the link they led to stays. */
    private static function cutBeforeLink(string $text, string $link): string
    {
        $cut = mb_substr($text, 0, self::MAX_LENGTH);

        return $link === '' || ! str_contains($text, $link) || str_contains($cut, $link)
            ? $cut
            : rtrim(mb_substr($text, 0, self::MAX_LENGTH - mb_strlen($link) - 1)).' '.$link;
    }
}
