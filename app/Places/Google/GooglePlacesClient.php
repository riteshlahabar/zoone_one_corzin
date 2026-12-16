<?php

declare(strict_types=1);

namespace App\Places\Google;

use App\Places\PlacesUnavailable;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;
use Throwable;

/**
 * The two Places API (New) calls we make:
 *
 *   https://developers.google.com/maps/documentation/places/web-service/nearby-search
 *   https://developers.google.com/maps/documentation/places/web-service/place-details
 *
 * The host is fixed and redirects are refused, so the key only ever goes to
 * Google. The key travels in a header, never in a URL, and log lines carry
 * only the HTTP status and Google's error code. Every failure becomes
 * PlacesUnavailable.
 */
final class GooglePlacesClient
{
    private const BASE_URL = 'https://places.googleapis.com/v1';

    public function __construct(
        private readonly Http $http,
        #[SensitiveParameter] private readonly string $key,
        private readonly int $timeoutSeconds,
    ) {}

    /**
     * @param  array<string, mixed>  $body
     * @param  list<string>  $fields
     * @return list<array<string, mixed>>
     */
    public function searchNearby(array $body, array $fields): array
    {
        $response = $this->send($fields, fn (PendingRequest $request): Response => $request
            ->post(self::BASE_URL.'/places:searchNearby', $body));

        $json = $response->successful() ? $response->json() : null;

        // Google answers "nothing here" with an empty object.
        if (! is_array($json) || ! is_array($json['places'] ?? [])) {
            throw $this->failure($response);
        }

        return array_values(array_filter($json['places'] ?? [], 'is_array'));
    }

    /**
     * One place, or null when Google no longer knows the id.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>|null
     */
    public function place(string $placeId, array $fields): ?array
    {
        $response = $this->send($fields, fn (PendingRequest $request): Response => $request
            ->get(self::BASE_URL.'/places/'.rawurlencode($placeId), ['languageCode' => 'en', 'regionCode' => 'IN']));

        if ($response->status() === 404) {
            return null;
        }

        $json = $response->successful() ? $response->json() : null;

        if (! is_array($json)) {
            throw $this->failure($response);
        }

        return $json;
    }

    /**
     * @param  list<string>  $fields
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(array $fields, callable $call): Response
    {
        try {
            return $call($this->http
                ->withHeaders(['X-Goog-Api-Key' => $this->key, 'X-Goog-FieldMask' => implode(',', $fields)])
                ->acceptJson()
                ->withoutRedirecting()
                ->timeout($this->timeoutSeconds)
                ->connectTimeout(min(3, $this->timeoutSeconds)));
        } catch (Throwable $e) {
            Log::warning('Google Places lookup failed.', ['error' => $e::class]);

            throw PlacesUnavailable::failed();
        }
    }

    private function failure(Response $response): PlacesUnavailable
    {
        $code = $response->json('error.status');

        Log::warning('Google Places lookup failed.', [
            'status' => $response->status(),
            'code' => is_string($code) && preg_match('/^[A-Z_]{1,40}$/', $code) === 1 ? $code : null,
        ]);

        return PlacesUnavailable::failed();
    }
}
