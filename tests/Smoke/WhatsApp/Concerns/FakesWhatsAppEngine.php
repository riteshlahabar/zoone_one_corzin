<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp\Concerns;

use App\Models\WhatsAppMessage;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * A fake WhatsApp engine through Http::fake: no network, no real number.
 * $engineMode picks how /status and /send answer; $sentToEngine records sends.
 */
trait FakesWhatsAppEngine
{
    private string $engineMode = 'connected';

    /** @var list<array{phone: string, message: string}> */
    private array $sentToEngine = [];

    private function fakeEngine(): void
    {
        config([
            'services.whatsapp.base_url' => 'http://127.0.0.1:8047',
            'services.whatsapp.api_key' => 'smoke-test-key',
            'services.whatsapp.timeout' => 5,
        ]);

        Http::fake(function (Request $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $connected = $this->engineMode !== 'qr';

            return match ($path) {
                '/status' => Http::response(['success' => true, 'connected' => $connected, 'state' => $connected ? 'ready' : 'qr', 'number' => '919800000001']),
                '/qr' => $connected
                    ? Http::response(['success' => true, 'connected' => true, 'qrImageDataUrl' => null])
                    : Http::response(['success' => true, 'connected' => false, 'qrImageDataUrl' => 'data:image/png;base64,iVBORw0KGgo=']),
                '/send' => $this->fakeSend($request),
                default => Http::response(['success' => true, 'message' => 'ok']),
            };
        });
    }

    private function fakeSend(Request $request)
    {
        return match ($this->engineMode) {
            'qr', 'send409' => Http::response(['success' => false], 409),
            'send500' => Http::response(['success' => false, 'message' => 'Failed to send message: boom'], 500),
            default => (function () use ($request) {
                $this->sentToEngine[] = ['phone' => (string) $request['phone'], 'message' => (string) $request['message']];

                return Http::response(['success' => true, 'data' => ['to' => $request['phone'].'@s.whatsapp.net']]);
            })(),
        };
    }

    /** @return list<string> message types queued, in order */
    private function queuedTypes(): array
    {
        return WhatsAppMessage::query()->orderBy('id')->pluck('message_type')->all();
    }
}
