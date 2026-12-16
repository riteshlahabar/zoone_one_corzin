<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\Item;
use App\Models\Order;
use App\Models\SellerLedgerEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Smoke\Concerns\RefundsProducts;
use Tests\TestCase;

/**
 * 2026_12_19_100001 with data: down, up again, and a down that would lose
 * requests. Its own in-memory database, outside RefreshDatabase's transaction:
 * SQLite rebuilds tables, which needs foreign keys switched off.
 */
final class SeveralRefundsMigrationSmokeTest extends TestCase
{
    use RefundsProducts;

    private Item $rice;

    private Item $dal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $this->buildOrderFixture('several-migration');
        $this->rice = $this->makePublishedItem('Basmati rice', '200');
        $this->dal = $this->makePublishedItem('Toor dal', '150');
        $this->fakeRazorpay();
    }

    public function test_down_and_up_again_keep_every_request_refund_and_entry(): void
    {
        $online = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'ONLINE');
        $cash = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]]);
        $open = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'OPEN');
        $sent = $this->approve($this->askFor($online, [$online->lines->first()->id => 1]));
        $handed = $this->approve($this->askFor($cash, [$cash->lines->first()->id => 1]));
        $waiting = $this->askFor($open, [$open->lines->first()->id => 1]);
        $before = [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise()];
        $refundedAt = DB::table('payments')->where('order_id', $online->id)->value('refunded_at');

        $this->migration()->down();

        $this->assertFalse(Schema::hasColumn('refund_requests', 'refunded_at'));
        $this->assertFalse(Schema::hasColumn('seller_ledger_entries', 'refund_request_id'));
        $this->assertTrue(Schema::hasIndex('refund_requests', ['order_id'], 'unique'));
        $this->assertSame(3, DB::table('refund_requests')->count());
        foreach ([$online, $cash] as $order) {
            $this->assertSame(1, DB::table('seller_ledger_entries')->where('order_id', $order->id)->where('type', 'refund')->count());
        }

        $this->migration()->up();

        $this->assertFalse(Schema::hasIndex('refund_requests', ['order_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('refund_requests', ['order_id']));
        $this->assertTrue(Schema::hasIndex('seller_ledger_entries', ['order_id', 'type'], 'unique'));
        $carried = DB::table('refund_requests')->find($sent->id);
        $this->assertSame([$sent->gateway_refund_id, $refundedAt], [$carried->gateway_refund_id, $carried->refunded_at]);
        foreach ([$handed, $waiting] as $request) {
            $this->assertNull(DB::table('refund_requests')->where('id', $request->id)->value('refunded_at'));
        }
        foreach ([[$online, $sent], [$cash, $handed]] as [$order, $request]) {
            $entry = SellerLedgerEntry::query()->where('refund_request_id', $request->id)->sole();
            $this->assertSame($order->order_number, $entry->order_number);
        }
        $this->assertSame($before, [$this->wallet()->balance->toPaise(), $this->wallet()->onHold->toPaise()]);

        // An order refunded before the change goes on with its next product.
        $this->approve($this->askFor(Order::query()->findOrFail($online->id), [$online->lines->last()->id => 1]));
        $this->assertSame((int) $online->grand_total_paise, $online->refresh()->refundedAmount()->toPaise());
    }

    public function test_down_refuses_and_changes_nothing_when_an_order_has_two_requests(): void
    {
        $order = $this->deliveredWith([[$this->rice, 1], [$this->dal, 1]], paidWith: 'TWO');
        foreach ($order->lines as $line) {
            $this->approve($this->askFor($order->refresh(), [$line->id => 1]));
        }

        try {
            $this->migration()->down();
            $this->fail('A rollback that loses requests must be refused.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('1 order(s) have more than one refund request', $e->getMessage());
        }

        $this->assertSame(2, DB::table('refund_requests')->whereNotNull('refunded_at')->count());
        $this->assertSame(2, DB::table('seller_ledger_entries')->whereNotNull('refund_request_id')->count());

    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_19_100001_allow_several_refund_requests_per_order.php');
    }
}
