<?php

declare(strict_types=1);

namespace App\Places\Overpass;

use App\Places\PlacesUnavailable;
use Illuminate\Http\Client\Factory as Http;
use Throwable;

/**
 * Sends one Overpass QL query and returns its raw elements. Every failure —
 * timeout, connection error, non-2xx, malformed JSON — becomes
 * PlacesUnavailable, so callers only ever handle one thing.
 */
final class OverpassClient
{
    public function __construct(
        private readonly Http $http,
        private readonly string $endpoint,
        private readonly int $timeoutSeconds,
        private readonly string $userAgent,
    ) {}

    /** @return list<array<string, mixed>> */
    public function elements(string $query): array
    {
        try {
            $response = $this->http
                ->withHeaders(['User-Agent' => $this->userAgent, 'Accept' => 'application/json'])
                ->timeout($this->timeoutSeconds)
                ->connectTimeout(min(5, $this->timeoutSeconds))
                ->asForm()
                ->post($this->endpoint, ['data' => $query]);
        } catch (Throwable $e) {
            report($e);

            throw PlacesUnavailable::failed('connection');
        }

        $elements = $response->successful() ? $response->json('elements') : null;

        if (! is_array($elements)) {
            throw PlacesUnavailable::failed('status '.$response->status());
        }

        return array_values(array_filter($elements, 'is_array'));
    }
}
