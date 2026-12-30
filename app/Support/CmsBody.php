<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Turns a stored page body into safe HTML. A body with no tags at all is
 * treated as plain text — escaped, blank lines become paragraphs, single
 * newlines become line breaks — so an admin can paste plain wording. Anything
 * with markup goes through HtmlSanitizer's whitelist.
 */
final class CmsBody
{
    public static function render(string $body): string
    {
        if (trim($body) === '') {
            return '';
        }

        if ($body === strip_tags($body)) {
            return self::paragraphs($body);
        }

        return HtmlSanitizer::clean($body);
    }

    /** Text without any markup: escaped, with its paragraphs and line breaks. */
    public static function paragraphs(string $text): string
    {
        if (trim($text) === '') {
            return '';
        }

        $blocks = preg_split('/\R{2,}/', trim(str_replace("\r\n", "\n", $text))) ?: [];

        return implode('', array_map(
            fn (string $block): string => '<p>'.nl2br(e(trim($block)), false).'</p>',
            $blocks,
        ));
    }
}
