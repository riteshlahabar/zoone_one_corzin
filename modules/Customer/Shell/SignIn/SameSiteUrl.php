<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

/**
 * The open-redirect guard. Turns a full URL into its path and query, and only
 * when scheme, host and port are this site's own; anything odd is null. The
 * caller rebuilds the address from the path, so the host is never the input's.
 */
final class SameSiteUrl
{
    private const MAX_LENGTH = 2000;

    public static function path(string $url, string $site): ?string
    {
        // Spaces, control characters and backslashes are read differently by
        // browsers and by parse_url(), so none is accepted.
        if (strlen($url) > self::MAX_LENGTH || preg_match('/[\x00-\x20\x7F\\\\]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);
        $own = parse_url($site);

        if ($parts === false || $own === false || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $origin = self::origin($parts);

        if ($origin === null || $origin !== self::origin($own)) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        $plain = rawurldecode($path);

        // No "//", no "." or ".." step, no hidden backslash or control character.
        if (preg_match('#^/(?!/)#', $path) !== 1
            || preg_match('#//|[\x00-\x1F\x7F\\\\]|/\.{1,2}(/|$)#', $plain) === 1) {
            return null;
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /** @param array<string, int|string> $parts */
    private static function origin(array $parts): ?string
    {
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return $scheme.'://'.$host.':'.($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    }
}
