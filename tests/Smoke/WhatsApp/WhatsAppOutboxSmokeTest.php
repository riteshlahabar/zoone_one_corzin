<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\WhatsApp\QueueWhatsAppMessageAction;
use App\Actions\WhatsApp\ResendWhatsAppMessageAction;
use App\Actions\WhatsApp\SendDueWhatsAppMessagesAction;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Support\IstDate;
use App\WhatsApp\Messages\MessageType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * The outbox sender: sends once, waits while the engine is offline, retries
 * only what certainly did not leave, drops stale rows, and never lets two
 * runs send one row.
 *
 *   php artisan test --filter=WhatsAppOutboxSmokeTest
 */
final class WhatsAppOutboxSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
    }

    public function test_a_due_message_is_sent_once_as_91_plus_ten_digits(): void
    {
        $this->queue('k1', '9123456789');

        $result = app(SendDueWhatsAppMessagesAction::class)->run(0);
        app(SendDueWhatsAppMessagesAction::class)->run(0);

        $this->assertSame(1, $result['sent']);
        $this->assertCount(1, $this->sentToEngine);
        $this->assertSame('919123456789', $this->sentToEngine[0]['phone'], 'a number starting 91 still gets the 91 prefix');
        $this->assertSame(WhatsAppMessage::SENT, WhatsAppMessage::query()->sole()->status);
        $this->assertNotNull(WhatsAppMessage::query()->sole()->sent_at);
    }

    public function test_the_same_event_and_person_is_queued_only_once(): void
    {
        $this->queue('same-key');
        $this->queue('same-key');

        $this->assertSame(1, WhatsAppMessage::query()->count());
    }

    public function test_nothing_is_touched_while_the_number_is_not_linked(): void
    {
        $this->queue('k1');
        $this->engineMode = 'qr';

        $result = app(SendDueWhatsAppMessagesAction::class)->run(0);

        $row = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppMessage::PENDING, $row->status);
        $this->assertSame(0, $row->attempts, 'an outage costs no attempt');
        $this->assertStringContainsString('not connected', $result['note']);
    }

    public function test_a_409_mid_run_is_retried_later_and_a_500_fails(): void
    {
        $this->queue('k1');
        $this->engineMode = 'send409';
        $this->assertSame(1, app(SendDueWhatsAppMessagesAction::class)->run(0)['retry']);

        $row = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppMessage::PENDING, $row->status);
        $this->assertTrue($row->available_at->isFuture());

        CarbonImmutable::setTestNow(IstDate::now()->addMinutes(2));
        $this->engineMode = 'send500';
        $this->assertSame(1, app(SendDueWhatsAppMessagesAction::class)->run(0)['failed']);
        $this->assertSame(WhatsAppMessage::FAILED, WhatsAppMessage::query()->sole()->status);
        CarbonImmutable::setTestNow();
    }

    public function test_a_timeout_after_sending_is_unknown_and_not_resent_by_itself(): void
    {
        $this->queue('k1');
        Http::fake([
            '*/status' => Http::response(['connected' => true, 'state' => 'ready']),
            '*/send' => fn () => throw new ConnectionException('Operation timed out'),
        ]);

        app(SendDueWhatsAppMessagesAction::class)->run(0);
        app(SendDueWhatsAppMessagesAction::class)->run(0);

        $row = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppMessage::UNKNOWN, $row->status);
        $this->assertSame(1, $row->attempts);

        $this->assertTrue(app(ResendWhatsAppMessageAction::class)->handle($row->id));
        $this->assertSame(WhatsAppMessage::PENDING, $row->refresh()->status);
    }

    public function test_an_old_message_is_dropped_as_stale(): void
    {
        $this->queue('k1');
        CarbonImmutable::setTestNow(IstDate::now()->addHours(SendDueWhatsAppMessagesAction::STALE_HOURS + 1));

        app(SendDueWhatsAppMessagesAction::class)->run(0);

        $this->assertSame(WhatsAppMessage::STALE, WhatsAppMessage::query()->sole()->status);
        $this->assertSame([], $this->sentToEngine);
        CarbonImmutable::setTestNow();
    }

    public function test_two_runs_cannot_claim_the_same_row(): void
    {
        $this->queue('k1');
        $id = (int) WhatsAppMessage::query()->value('id');
        $outbox = app(WhatsAppMessageRepositoryContract::class);

        $first = $outbox->claim($id, 'run-a');
        $second = $outbox->claim($id, 'run-b');

        $this->assertNotNull($first);
        $this->assertNull($second);
        $this->assertSame([], $outbox->dueIds(10), 'a claimed row is not due for anyone else');
    }

    public function test_a_skipped_row_is_never_sent_or_resent(): void
    {
        $this->queue('k1', null);

        app(SendDueWhatsAppMessagesAction::class)->run(0);

        $row = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppMessage::SKIPPED, $row->status);
        $this->assertFalse(app(ResendWhatsAppMessageAction::class)->handle($row->id));
        $this->assertSame([], $this->sentToEngine);
    }

    public function test_the_engine_never_gets_the_key_from_anywhere_but_config(): void
    {
        $this->queue('k1');
        app(SendDueWhatsAppMessagesAction::class)->run(0);

        Http::assertSent(fn ($request): bool => $request->hasHeader('x-api-key', 'smoke-test-key')
            && str_starts_with($request->url(), 'http://127.0.0.1:8047/'));
    }

    private function queue(string $key, ?string $phone = '9876543210'): void
    {
        app(QueueWhatsAppMessageAction::class)->handle(
            MessageType::OrderAccepted,
            $phone,
            ['name' => 'Asha', 'shop' => 'Shop', 'order_no' => 'ZO-1', 'link' => 'http://x/1'],
            $key,
            'ZO-1',
        );
    }
}
