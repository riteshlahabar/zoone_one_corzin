<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Search tags as the seller types them ("Spicy, Biryani ,spicy") into the one
 * stored form: lower-case, trimmed, single-spaced, de-duplicated, joined by
 * commas ("spicy,biryani"). The storefront search matches against it.
 */
final class TagList
{
    public const MAX_TAGS = 20;

    public const MAX_TAG_LENGTH = 40;

    /** The column is string(500). */
    public const MAX_LENGTH = 500;

    /** The stored form, or null when nothing usable was typed. */
    public static function normalise(?string $input): ?string
    {
        $tags = self::parse((string) $input);

        return $tags === [] ? null : implode(',', $tags);
    }

    /** @return list<string> */
    public static function parse(string $input): array
    {
        $tags = [];

        foreach (explode(',', $input) as $raw) {
            $tag = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $raw)));

            if ($tag !== '' && ! in_array($tag, $tags, true)) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    /** Why the input cannot be stored, or null when it can. */
    public static function problem(string $input): ?string
    {
        $tags = self::parse($input);

        if (count($tags) > self::MAX_TAGS) {
            return 'Use at most '.self::MAX_TAGS.' tags.';
        }

        foreach ($tags as $tag) {
            if (mb_strlen($tag) > self::MAX_TAG_LENGTH) {
                return "The tag \"{$tag}\" is longer than ".self::MAX_TAG_LENGTH.' characters.';
            }
        }

        if (mb_strlen(implode(',', $tags)) > self::MAX_LENGTH) {
            return 'All tags together must stay under '.self::MAX_LENGTH.' characters.';
        }

        return null;
    }
}
