<?php

declare(strict_types=1);

namespace App\WhatsApp\Hooks;

/**
 * Links in messages are built from APP_URL, never from the request: a
 * message may be queued during a request on any host name.
 */
final class MessageLinks
{
    /** @param  array<string, mixed>  $parameters */
    public static function to(string $route, array $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($route, $parameters, false);
    }
}
