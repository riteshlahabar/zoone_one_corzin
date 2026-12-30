<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A store's description (sellers.description): light formatting from the text
 * editor of My Store → Storefront, stored as clean HTML.
 *
 * Print html() unescaped, or plain() where only text fits: never the column
 * itself. Until 30-12-2026 it held plain text. That is still read, with its
 * line breaks, and becomes HTML when the store next saves the form.
 */
final class StoreDescription
{
    /** Characters a customer reads. */
    public const MAX_TEXT = 1000;

    /** Characters with the formatting tags, before cleaning. */
    public const MAX_HTML = 20000;

    /** What the editor's toolbar can make. No links: they lead customers off the site. */
    private const TAGS = ['p', 'br', 'h3', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li'];

    /** What is stored for the text a seller sent, or null when nothing is left to read in it. */
    public static function fromInput(string $input): ?string
    {
        $text = self::plain($input);

        return match (true) {
            $text === '' => null,
            // The form refuses it; whatever else comes is cut, without its formatting.
            mb_strlen($text) > self::MAX_TEXT => CmsBody::paragraphs(mb_substr($text, 0, self::MAX_TEXT)),
            default => self::html($input),
        };
    }

    /** Safe HTML: cleaned again on every call, whatever the column holds. Empty when there is no description. */
    public static function html(?string $stored): string
    {
        $stored = (string) $stored;

        // "Rooms < ₹500" is text, not a tag.
        return preg_match('~<[a-z/!?]~i', $stored) === 1
            ? HtmlSanitizer::clean($stored, self::TAGS)
            : CmsBody::paragraphs($stored);
    }

    /** The text alone, each paragraph and list point on a line of its own. Not escaped. */
    public static function plain(?string $stored): string
    {
        $lines = preg_replace('~<br\s*/?>|</?(?:p|h3|ul|ol|li)>~i', "\n", self::html($stored));
        $text = html_entity_decode(strip_tags((string) $lines), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/[^\S\n]+/u', ' ', $text);

        return trim((string) preg_replace('/ ?\n[ \n]*/', "\n", $text));
    }

    /** Characters a customer would read in what a seller sent. */
    public static function length(string $input): int
    {
        return mb_strlen(self::plain($input));
    }
}
