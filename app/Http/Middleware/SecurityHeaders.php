<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser hardening headers on every web response.
 *
 *  - nosniff: an uploaded file is never run as a script or page because a
 *    browser guessed its type.
 *  - SAMEORIGIN: no other site can load the panels in a hidden frame and trick
 *    an admin or seller into clicking (clickjacking).
 *  - Referrer-Policy: order and booking URLs are not leaked to other sites.
 *  - Permissions-Policy: location stays available to our own pages (the
 *    storefront's "use my location"); camera and microphone are off.
 *  - HSTS only over HTTPS, so local http testing is unaffected.
 *
 * A header a controller already set (e.g. a file download) is kept.
 */
final class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'geolocation=(self), camera=(), microphone=(), payment=(self "https://checkout.razorpay.com" "https://api.razorpay.com")',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
