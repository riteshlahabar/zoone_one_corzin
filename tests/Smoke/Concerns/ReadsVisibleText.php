<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

/**
 * The words a person sees on a page, and the machine text among them:
 * `business_type`, "The form.business type field", or an acronym title-cased
 * from its key ("Gstin").
 */
trait ReadsVisibleText
{
    /** Words that may hold an underscore on a screen, each with its reason. */
    private const ALLOWED = [
        // An e-mail address, a web address or a file name is shown as it is.
        '/\S+@\S+/', '/https?:\/\/\S+/', '/[\w.\-\/]+\.(pdf|jpe?g|png|webp|csv|xlsx?)\b/i',
        // Razorpay's own reference, copied into its dashboard to find a payment.
        '/\b(order|pay|rfnd|sub|plan)_[A-Za-z0-9]{8,}\b/',
        // A WhatsApp message word in braces, such as {order_no}: the admin page says each is filled in.
        '/\{[a-z]+(?:_[a-z]+)*\}/',
    ];

    private const MACHINE_TEXT = [
        '/\b[A-Za-z]+(?:_[A-Za-z0-9]+)+\b/',
        '/\b(?:form|variant|attrs|state|data)\.[a-z0-9]+(?: [a-z0-9]+)*/',
        '/\b[a-z]+\.\d+\.[a-z]+/',
        '/\b(?:gst|gstin|fssai|kyc|ifsc|sku|hsn|utr|Cod|Gstin|Gst|Fssai|Kyc|Upi|Ifsc|Sku|Hsn|Utr|Mrp|Url|Paise)\b/',
    ];

    /**
     * Stored codes standing alone in a table cell or badge, such as `cod` or
     * `open`: a word, but not the word a person is meant to read.
     */
    private function rawCodes(string $html): array
    {
        preg_match_all('/<(?:td|span|b|strong|dd|p)\b[^>]*>\s*(cod|razorpay|offline|manual|simulated|open|closed|answered|pending|paid|approved|rejected|customer|seller|admin|system|product|food|service|pickup|both|veg|na|percent|flat|credit|debit|online)\s*</', $html, $codes);

        return array_map(fn (string $code): string => "cell \"{$code}\"", $codes[1]);
    }

    private function visibleText(string $html): string
    {
        $html = (string) preg_replace(['/<!--.*?-->/s', '/<(script|style|template|noscript)\b.*?<\/\1>/si'], ' ', $html);
        // Hints and labels are read by people too, though they are attributes.
        preg_match_all('/\s(?:placeholder|title|alt|aria-label)="([^"]*)"/i', $html, $hints);
        $text = preg_replace('/<[^>]*>/', ' ', (string) preg_replace('/"[^"]*"/', '""', $html));
        $text = html_entity_decode($text.' | '.implode(' | ', $hints[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** @return list<string> Each machine word, with the words around it. */
    private function machineText(string $text): array
    {
        $text = (string) preg_replace(self::ALLOWED, '', $text);
        $found = [];

        foreach (self::MACHINE_TEXT as $pattern) {
            preg_match_all('/.{0,40}'.substr($pattern, 1, -1).'.{0,25}/u', $text, $matches);
            $found = [...$found, ...$matches[0]];
        }

        return array_values(array_unique($found));
    }
}
