<?php

declare(strict_types=1);

namespace App\Banking\Razorpay;

use App\Banking\IfscLookup;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * GET https://ifsc.razorpay.com/{IFSC}: no key, JSON for a known code, 404
 * with the body "Not Found" for an unknown one.
 *
 * PRIVACY: the code is the only thing sent. No account detail, no site name
 * and a generic User-Agent; keep it that way. Redirects are refused, so the
 * code goes to no other host. Log lines carry no code.
 */
final class RazorpayIfscClient
{
    /** Length of seller_bank_accounts.bank_name and .branch. */
    private const TEXT_LENGTH = 120;

    public function __construct(
        private readonly Http $http,
        private readonly string $url,
        private readonly int $timeoutSeconds,
    ) {}

    /** @param  string  $ifsc  already checked against the IFSC pattern */
    public function fetch(string $ifsc): IfscLookup
    {
        try {
            $response = $this->http
                ->withUserAgent('Mozilla/5.0')
                ->acceptJson()
                ->withoutRedirecting()
                ->timeout($this->timeoutSeconds)
                ->connectTimeout(min(3, $this->timeoutSeconds))
                ->get(rtrim($this->url, '/').'/'.rawurlencode($ifsc));

            return $this->read($response, $ifsc);
        } catch (Throwable $e) {
            Log::warning('IFSC lookup failed.', ['error' => $e::class]);

            return IfscLookup::unavailable();
        }
    }

    private function read(Response $response, string $ifsc): IfscLookup
    {
        // The body is checked too: a 404 from a moved or broken service is not a verdict on the code.
        if ($response->status() === 404 && strcasecmp(trim($response->body(), "\" \r\n\t"), 'Not Found') === 0) {
            return IfscLookup::notFound();
        }

        $json = $response->status() === 200 ? $response->json() : null;
        $bank = is_array($json) ? $this->text($json['BANK'] ?? null) : '';

        if ($bank === '' || ($json['IFSC'] ?? null) !== $ifsc) {
            Log::warning('IFSC lookup gave an unexpected reply.', ['status' => $response->status()]);

            return IfscLookup::unavailable();
        }

        return IfscLookup::found($bank, $this->text($json['BRANCH'] ?? null), $this->text($json['CITY'] ?? null));
    }

    /** One line of plain characters that fits its column. */
    private function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $line = Str::squish((string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $value));

        return trim(mb_substr($line, 0, self::TEXT_LENGTH));
    }
}
