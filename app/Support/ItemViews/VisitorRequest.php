<?php

declare(strict_types=1);

namespace App\Support\ItemViews;

use Illuminate\Http\Request;

/**
 * Whether a request looks like a person opening a page. It catches the bots
 * that say so, link previews, scripts and pages a browser loads in advance;
 * a bot that pretends to be a browser passes.
 */
final class VisitorRequest
{
    /** "Cubot" is a phone brand, not a bot. */
    private const BOTS = '/(?<!cu)bot\b|crawl|spider|slurp|facebookexternalhit|facebookcatalog|^whatsapp|bingpreview|mediapartners'
        .'|headless|phantomjs|lighthouse|pagespeed|pingdom|uptime|monitoring'
        .'|^curl|^wget|python|scrapy|okhttp|go-http-client|^java\/|libwww|httpclient|guzzle|postman|^node|axios/i';

    public static function isPersonOpeningPage(Request $request): bool
    {
        $agent = trim((string) $request->userAgent());
        $purpose = $request->headers->get('Sec-Purpose').' '.$request->headers->get('Purpose').' '.$request->headers->get('X-Moz');

        return $request->isMethod('GET')
            && $agent !== ''
            && preg_match(self::BOTS, $agent) !== 1
            && stripos($purpose, 'prefetch') === false;
    }
}
