<?php

declare(strict_types=1);

namespace App\WhatsApp;

use App\WhatsApp\Contracts\WhatsAppGateway;
use App\WhatsApp\Data\EngineReply;
use App\WhatsApp\Data\EngineState;
use App\WhatsApp\Data\EngineStatus;
use App\WhatsApp\Data\QrCode;
use App\WhatsApp\Data\SendOutcome;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Talks to the engine over HTTP with the x-api-key header.
 *
 * Nothing the engine says is passed on raw: /status carries server paths,
 * /send echoes the phone, error replies carry exception text. Each answer is
 * reduced to a typed result here, and the key never leaves this class.
 * Redirects are not followed, so the configured host is the only host.
 */
final class HttpWhatsAppGateway implements WhatsAppGateway
{
    /** Log out waits for WhatsApp to unlink, which can take over 7 seconds. */
    private const LOGOUT_TIMEOUT = 20;

    private const CONNECT_TIMEOUT = 3;

    public function __construct(private readonly WhatsAppConfig $config) {}

    public function isConfigured(): bool
    {
        return $this->config->isConfigured();
    }

    public function status(): EngineStatus
    {
        $response = $this->call('get', '/status');

        if (! $response instanceof Response) {
            return new EngineStatus($response);
        }

        if ($failed = $this->keyProblem($response)) {
            return new EngineStatus($failed);
        }

        if (! $response->successful()) {
            return new EngineStatus(EngineState::NeedsAttention);
        }

        $connected = $response->json('connected') === true;
        $number = WhatsAppNumber::tenDigits((string) $response->json('number', ''));

        return new EngineStatus(
            EngineState::fromEngine($connected, (string) $response->json('state', '')),
            $connected ? $number : null,
        );
    }

    public function qr(): QrCode
    {
        $response = $this->call('get', '/qr');

        if (! $response instanceof Response || ! $response->successful()) {
            return QrCode::none();
        }

        if ($response->json('connected') === true) {
            return QrCode::connected();
        }

        $image = $response->json('qrImageDataUrl');

        return is_string($image) ? QrCode::image($image) : QrCode::none();
    }

    public function send(string $phone, string $message, ?int $timeout = null): SendOutcome
    {
        if (! $this->config->isConfigured()) {
            return SendOutcome::NotSetUp;
        }

        try {
            $response = $this->request($timeout ?? $this->config->timeout())
                ->post($this->config->baseUrl().'/send', ['phone' => $phone, 'message' => $message]);
        } catch (ConnectionException $e) {
            return $this->neverLeft($e) ? SendOutcome::Unreachable : SendOutcome::Unknown;
        } catch (Throwable) {
            return SendOutcome::Unknown;
        }

        return match (true) {
            $response->successful() && $response->json('success') !== false => SendOutcome::Sent,
            $response->status() === 401 => SendOutcome::WrongKey,
            $response->status() === 409 => SendOutcome::NotConnected,
            $response->status() === 422 => SendOutcome::Refused,
            $response->status() === 500 && $this->isKeyMissingReply($response) => SendOutcome::EngineKeyMissing,
            default => SendOutcome::EngineError,
        };
    }

    public function restart(): EngineReply
    {
        $response = $this->call('post', '/restart');

        return $this->reply($response, 'Restart asked. The page will show the new state in a few seconds.');
    }

    public function logout(): EngineReply
    {
        $response = $this->call('post', '/logout', self::LOGOUT_TIMEOUT);

        if ($response instanceof Response && $response->status() === 409) {
            return new EngineReply(false, 'A log out is already running. Wait a few seconds, then press Refresh.');
        }

        return $this->reply($response, 'Logged out. A new QR code will appear for the next phone to scan.');
    }

    private function reply(Response|EngineState $response, string $success): EngineReply
    {
        if (! $response instanceof Response) {
            return new EngineReply(false, $response->label().'. '.$response->hint());
        }

        if ($failed = $this->keyProblem($response)) {
            return new EngineReply(false, $failed->label().'. '.$failed->hint());
        }

        return $response->successful() && $response->json('success') !== false
            ? new EngineReply(true, $success)
            : new EngineReply(false, 'The service could not do that. Press Refresh and try again.');
    }

    /** A Response, or the state that explains why there is none. */
    private function call(string $method, string $path, ?int $timeout = null): Response|EngineState
    {
        if (! $this->config->isConfigured()) {
            return EngineState::NotSetUp;
        }

        try {
            return $this->request($timeout ?? $this->config->timeout())->{$method}($this->config->baseUrl().$path);
        } catch (Throwable) {
            return EngineState::Unreachable;
        }
    }

    private function request(int $timeout): PendingRequest
    {
        return Http::withHeaders(['x-api-key' => $this->config->apiKey()])
            ->acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->connectTimeout(min(self::CONNECT_TIMEOUT, $timeout))
            ->timeout($timeout);
    }

    private function keyProblem(Response $response): ?EngineState
    {
        return match (true) {
            $response->status() === 401 => EngineState::WrongKey,
            $response->status() === 500 && $this->isKeyMissingReply($response) => EngineState::EngineKeyMissing,
            default => null,
        };
    }

    /** The engine answers 500 to every call while its own key is unset. */
    private function isKeyMissingReply(Response $response): bool
    {
        return str_contains(strtolower((string) $response->json('message', '')), 'api key is not configured');
    }

    /**
     * True when the request certainly never reached the engine: refused, no
     * such host, TLS failure, or a timeout before the connection was made
     * (Guzzle's ConnectException family). A timeout after connecting is a
     * different exception and means WhatsApp may already have the message.
     */
    private function neverLeft(ConnectionException $e): bool
    {
        return $e->getPrevious() instanceof ConnectException;
    }
}
