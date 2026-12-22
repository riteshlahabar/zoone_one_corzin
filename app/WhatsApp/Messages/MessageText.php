<?php

declare(strict_types=1);

namespace App\WhatsApp\Messages;

/** Fills {placeholders} in a message text, and finds the ones a text may not use. */
final class MessageText
{
    /** @param  array<string, string>  $values */
    public static function render(string $template, array $values): string
    {
        $text = preg_replace_callback(
            '/\{([a-z_]+)\}/',
            fn (array $m): string => array_key_exists($m[1], $values) ? self::clean($values[$m[1]]) : $m[0],
            $template,
        ) ?? $template;

        return mb_substr(trim($text), 0, 1000);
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

    /** One line, no control characters: a value can never inject a new paragraph of text. */
    private static function clean(string $value): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';

        return mb_substr(trim($value), 0, 200);
    }
}
