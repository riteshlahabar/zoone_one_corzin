<?php

declare(strict_types=1);

namespace App\Support;

/**
 * An item's seller-written "Other specifications": free text with light
 * formatting, stored in items.specifications as {"html": "..."}.
 *
 * Until 21-12-2026 that column held a list of {label, value} rows. Those rows
 * are still read: they show as before, open in the editor as one "Label: value"
 * line each, and become {"html"} when their seller next saves the item.
 */
final class SpecificationText
{
    /** Characters a customer reads. */
    public const MAX_TEXT = 5000;

    /** Characters with the formatting tags, before cleaning. */
    public const MAX_HTML = 20000;

    /** What the editor's toolbar can make. No links: they lead buyers off the site. */
    private const TAGS = ['p', 'br', 'h3', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li'];

    /**
     * What is stored for the text a seller sent, or null when nothing is left
     * to read in it.
     *
     * @return array{html: string}|null
     */
    public static function fromInput(string $input): ?array
    {
        $html = self::clean($input);

        return self::plain($html) === '' ? null : ['html' => $html];
    }

    /** Characters a customer would read in what a seller sent. */
    public static function length(string $input): int
    {
        return mb_strlen(self::plain(self::clean($input)));
    }

    /**
     * Cleaned again on every render, so it is safe to print unescaped whatever
     * the column holds.
     *
     * @param  array<mixed>|null  $stored
     */
    public static function html(?array $stored): string
    {
        return is_string($stored['html'] ?? null) ? self::clean($stored['html']) : '';
    }

    /**
     * The older label and value rows, for an item not saved since.
     *
     * @param  array<mixed>|null  $stored
     * @return list<array{label: string, value: string}>
     */
    public static function rows(?array $stored): array
    {
        return array_values(array_filter(
            $stored ?? [],
            fn (mixed $row): bool => is_array($row) && isset($row['label'], $row['value']),
        ));
    }

    /**
     * What the editor opens with.
     *
     * @param  array<mixed>|null  $stored
     */
    public static function forEditor(?array $stored): string
    {
        return self::html($stored).implode('', array_map(
            fn (array $row): string => '<p><strong>'.e($row['label']).':</strong> '.e($row['value']).'</p>',
            self::rows($stored),
        ));
    }

    /** CmsBody turns text sent without any tag into paragraphs. */
    private static function clean(string $html): string
    {
        return HtmlSanitizer::clean(CmsBody::render($html), self::TAGS);
    }

    private static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (string) preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $text);
    }
}
