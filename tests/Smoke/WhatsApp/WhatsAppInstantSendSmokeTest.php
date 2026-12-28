<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\Order\MarkOrderPlacedAction;
use App\Actions\WhatsApp\SendDueWhatsAppMessagesAction;
use App\Models\Order;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * A message goes out the moment its change commits, right after the response,
 * with no cron run; the 10-second scheduler run is only the backup, and the
 * two never send one row twice.
 *
 *   php artisan test --filter=WhatsAppInstantSendSmokeTest
 */
final class WhatsAppInstantSendSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    /** Sends the engine had seen when the page's code finished, before the response went. */
    private ?int $sentBeforeResponse = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->buildOrderFixture('wa-now');
    }

    public function test_placing_an_order_sends_both_messages_right_after_the_response(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 2]]);

        $this->placeInARequest($order);

        $this->assertSame(0, $this->sentBeforeResponse, 'nothing is sent while the page is still being built');
        $this->assertCount(2, $this->sentToEngine, 'both went with no cron run');

        $customer = WhatsAppMessage::query()->where('audience', 'customer')->sole();
        $seller = WhatsAppMessage::query()->where('audience', 'seller')->sole();
        $this->assertSame(['order_placed', 'seller_new_order'], $this->queuedTypes());
        $this->assertSame(['phone' => '919900110044', 'message' => $customer->body], $this->sentToEngine[0]);
        $this->assertSame(['phone' => '919900110022', 'message' => $seller->body], $this->sentToEngine[1]);
        $this->assertStringContainsString("your order {$order->order_number} at Smoke Kitchen is placed", $customer->body);
        $this->assertStringStartsWith("New order {$order->order_number} from Smoke Customer.", $seller->body);
        $this->assertSame([WhatsAppMessage::SENT, WhatsAppMessage::SENT], [$customer->status, $seller->status]);
        $this->assertSame([1, 1], [$customer->attempts, $seller->attempts]);
    }

    public function test_the_backup_run_and_the_instant_send_never_both_send_a_row(): void
    {
        $order = $this->makePlacedOrder([[$this->makePublishedItem(), 1]]);

        // The 10-second run gets there first; the instant send then finds nothing due.
        $this->assertSame(2, app(SendDueWhatsAppMessagesAction::class)->run()['sent']);
        $this->finishRequest();
        $this->assertCount(2, $this->sentToEngine);

        // The instant send first; the next run finds nothing due.
        $second = $this->makePlacedOrder([[$this->makePublishedItem('Second'), 1]]);
        $this->finishRequest();
        $this->assertSame(0, app(SendDueWhatsAppMessagesAction::class)->run()['sent']);
        $this->assertCount(4, $this->sentToEngine);

        // A run is mid-send on a row when the request ends: the instant send leaves it.
        $third = $this->makePlacedOrder([[$this->makePublishedItem('Third'), 1]]);
        $ids = WhatsAppMessage::query()->where('status', WhatsAppMessage::PENDING)->orderBy('id')->pluck('id')->all();
        $this->assertNotNull(app(WhatsAppMessageRepositoryContract::class)->claim($ids[0], 'backup-run'));
        $this->finishRequest();

        $this->assertCount(5, $this->sentToEngine, 'only the row the run did not hold');
        $this->assertSame(WhatsAppMessage::SENDING, WhatsAppMessage::query()->find($ids[0])->status);
        $this->assertSame(5, WhatsAppMessage::query()->where('status', WhatsAppMessage::SENT)->count());
        $this->assertSame(
            [$order->order_number, $second->order_number, $third->order_number],
            WhatsAppMessage::query()->where('audience', 'customer')->orderBy('id')->pluck('reference')->all(),
        );
    }

    public function test_engine_down_leaves_the_rows_for_the_backup_run_to_send(): void
    {
        $this->engineMode = 'qr';
        $this->placeInARequest($this->makeOrder([[$this->makePublishedItem(), 1]]));

        $this->assertSame([], $this->sentToEngine);
        $this->assertCount(1, Http::recorded(fn (Request $r): bool => str_ends_with($r->url(), '/send')), 'stops at the first failure');
        [$customer, $seller] = WhatsAppMessage::query()->orderBy('id')->get()->all();
        $this->assertSame([WhatsAppMessage::PENDING, WhatsAppMessage::PENDING], [$customer->status, $seller->status]);
        $this->assertSame(1, $customer->attempts);
        $this->assertTrue($customer->available_at->isFuture(), 'the normal retry wait');
        $this->assertSame(0, $seller->attempts, 'never tried, due now');

        $this->engineMode = 'connected';
        $this->assertSame(1, app(SendDueWhatsAppMessagesAction::class)->run()['sent']);

        CarbonImmutable::setTestNow(IstDate::now()->addMinutes(2));
        $this->assertSame(1, app(SendDueWhatsAppMessagesAction::class)->run()['sent']);
        CarbonImmutable::setTestNow();

        $this->assertCount(2, $this->sentToEngine);
        $this->assertSame(2, WhatsAppMessage::query()->where('status', WhatsAppMessage::SENT)->count());
    }

    public function test_a_rolled_back_change_sends_nothing(): void
    {
        $order = $this->makeOrder([[$this->makePublishedItem(), 1]]);

        Route::get('/smoke/whatsapp-now-rollback', function () use ($order) {
            try {
                DB::transaction(function () use ($order): void {
                    app(MarkOrderPlacedAction::class)->handle($order);

                    throw new RuntimeException('payment step failed');
                });
            } catch (RuntimeException) {
            }

            return response('rolled back');
        });

        $this->get('/smoke/whatsapp-now-rollback')->assertOk();

        $this->assertSame(0, WhatsAppMessage::query()->count());
        $this->assertSame([], $this->sentToEngine);
        Http::assertNothingSent();
    }

    /** One real request through the HTTP kernel, so its terminate step runs. */
    private function placeInARequest(Order $order): void
    {
        Route::get('/smoke/whatsapp-now', function () use ($order) {
            app(MarkOrderPlacedAction::class)->handle($order);
            $this->sentBeforeResponse = count($this->sentToEngine);

            return response('placed');
        });

        $this->get('/smoke/whatsapp-now')->assertOk()->assertSee('placed');
    }

    /** What the HTTP kernel, an artisan command or a queued job does at its end. */
    private function finishRequest(): void
    {
        app(DeferredCallbackCollection::class)->invoke();
    }
}
