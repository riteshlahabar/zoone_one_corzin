<?php

declare(strict_types=1);

namespace App\WhatsApp;

/**
 * Where the engine is and the key it wants — from config/services.php, which
 * reads the environment. Never from a screen or a table: an address an admin
 * could type would let the server be pointed at any host (SSRF), and the key
 * would travel through a browser.
 *
 * The address is accepted only when it is https, or plain http to this
 * machine (127.0.0.1 / localhost), where the engine usually runs beside the
 * site. Anything else counts as "not set up", so WhatsApp stays quietly off.
 */
final class WhatsAppConfig
{
    public function baseUrl(): ?string
    {
        $url = rtrim(trim((string) config('services.whatsapp.base_url', '')), '/');

        return $this->isAllowed($url) ? $url : null;
    }

    public function apiKey(): string
    {
        return trim((string) config('services.whatsapp.api_key', ''));
    }

    /** Seconds for status, QR, restart and the outbox sends. */
    public function timeout(): int
    {
        return max(2, min(30, (int) config('services.whatsapp.timeout', 10)));
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl() !== null && $this->apiKey() !== '';
    }

    /** Something was set, but the address breaks the http/https rule. */
    public function hasRefusedAddress(): bool
    {
        $raw = trim((string) config('services.whatsapp.base_url', ''));

        return $raw !== '' && $this->baseUrl() === null;
    }

    private function isAllowed(string $url): bool
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        // No user:password@ in the address, and no query or fragment to
        // smuggle anything onto every request.
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }

        if ($scheme === 'https') {
            return $host !== '';
        }

        return $scheme === 'http' && in_array($host, ['127.0.0.1', 'localhost'], true);
    }
}
