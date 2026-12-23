<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Actions\Payout\RunWeeklySettlementsAction;
use App\Actions\Wallet\ApproveWithdrawalAction;
use App\Actions\Wallet\RequestWithdrawalAction;
use App\Enums\PayoutStatus;
use App\Exceptions\WalletException;
use App\Models\Order;
use App\Models\Payout;
use App\Models\PayoutLine;
use App\Models\SellerLedgerEntry;
use App\Models\WithdrawalRequest;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use App\Support\Wallet\SellerWallet;
use App\Support\Wallet\WalletSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Tests\Smoke\Concerns\BuildsAWallet;
use Tests\TestCase;

/**
 * A settlement pays only online money the shop has not already withdrawn
 * (owner's rule, 23/12/2026).
 *
 *   php artisan test --filter=SettlementOnlineOnlySmokeTest
 */
final class SettlementOnlineOnlySmokeTest extends TestCase
{
    use BuildsAWallet, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The return-window gate is tested in SellerPaymentHoldSmokeTest.
        config(['refunds.window_days' => 0]);
        $this->buildOrderFixture('smoke-online-only');
        $this->actingAs($this->marketplaceAdmin);
    }

    public function test_a_cod_order_is_never_settled(): void
    {
        $cod = $this->deliveredCodOrder('1900');

        $this->assertSame([], app(PayoutRepositoryContract::class)->settleableStoreOptions());
        $this->openRun()->assertDontSee($cod->order_number)
            ->call('submit')->assertHasErrors('form.seller_id')->assertSee('has no unsettled delivered orders or bookings paid online');

        $this->travel(8)->days();
        $this->assertSame(['built' => 0, 'skipped' => 0], app(RunWeeklySettlementsAction::class)->run());
        $this->assertSame(0, Payout::query()->count());
    }

    public function test_beside_an_online_order_the_cod_one_is_left_out_and_its_commission_comes_off(): void
    {
        $online = $this->deliveredOnlineOrder('1400');
        $cod = $this->deliveredCodOrder('1900');
        $due = (int) $cod->commission_total_paise;
        $toPay = (int) $online->seller_payout_paise - $due;

        $this->openRun()->assertSee($online->order_number)->assertDontSee($cod->order_number)
            ->assertSee('Less: already withdrawn')->assertSee($this->rupees($due))
            ->assertSee('To pay now')->assertSee($this->rupees($toPay))
            ->call('submit')->assertHasNoErrors();

        $payout = Payout::query()->sole();
        $this->assertSame((int) $online->id, (int) $payout->lines()->sole()->order_id);
        $this->assertSame([$toPay, $due], [(int) $payout->net_paise, $payout->reduction()->toPaise()]);
    }

    /** 23/12/2026: 600 was withdrawn, then the full 1,260 settled, and the shop owed money back. */
    public function test_money_already_withdrawn_is_not_settled_again(): void
    {
        $order = $this->deliveredOnlineOrder('1400');
        $this->withdraw(60000);
        $left = (int) $order->seller_payout_paise - 60000;

        $run = $this->openRun()->assertSee($this->rupees((int) $order->seller_payout_paise))
            ->assertSee('Less: already withdrawn')->assertSee('₹600.00')
            ->assertSee('To pay now')->assertSee($this->rupees($left));
        $this->assertSame($left, $run->instance()->previewNet()->toPaise());
        $run->call('submit')->assertHasNoErrors();

        $payout = Payout::query()->sole();
        $this->assertSame([$left, 60000], [(int) $payout->net_paise, $payout->reduction()->toPaise()]);

        $statement = $this->statement($payout)
            ->assertSee('earned the store '.$this->rupees((int) $order->seller_payout_paise))
            ->assertSee('₹600.00 of it was already withdrawn')
            ->assertSee($this->rupees($left).' is owed to');
        $statement->call('openTransfer')->set('reference', 'NEFT-1234')->call('markPaid')->assertHasNoErrors();

        $this->assertSame(PayoutStatus::Paid, $payout->refresh()->status);
        $this->assertSame(0, $this->summary()->balance->toPaise(), 'The shop owes nothing back.');
    }

    /** Asked for but not yet approved is spent too, and the settlement leaves nothing to withdraw. */
    public function test_a_pending_withdrawal_and_a_settlement_never_share_money(): void
    {
        $order = $this->deliveredOnlineOrder('1400');
        $request = $this->requestWithdrawal(60000);

        $payout = $this->settle();
        $this->assertSame((int) $order->seller_payout_paise - 60000, (int) $payout->net_paise);

        try {
            app(RequestWithdrawalAction::class)->handle($this->store, Money::fromPaise(50000), $this->owner);
            $this->fail('The settlement already holds this money.');
        } catch (WalletException) {
            $this->assertSame(1, WithdrawalRequest::query()->count());
        }

        app(ApproveWithdrawalAction::class)->handle($request, $this->marketplaceAdmin, 'UTR-9988');
        $this->statement($payout)->call('openTransfer')->set('reference', 'NEFT-1234')->call('markPaid')->assertHasNoErrors();
        $this->assertSame(0, $this->summary()->balance->toPaise());
    }

    public function test_nothing_left_in_the_wallet_is_refused_by_hand_and_skipped_weekly(): void
    {
        $order = $this->deliveredOnlineOrder('1400');
        $this->withdraw((int) $order->seller_payout_paise);

        $this->openRun()->call('submit')->assertHasErrors('form.seller_id')->assertSee('has no money left in its wallet to settle');

        $this->travel(8)->days();
        $this->assertSame(['built' => 0, 'skipped' => 1], app(RunWeeklySettlementsAction::class)->run());
        $this->assertSame([0, 0], [Payout::query()->count(), PayoutLine::query()->count()]);
    }

    /** The ₹500 minimum is about what would be paid, not about what was sold. */
    public function test_the_weekly_minimum_is_checked_after_the_reduction(): void
    {
        $first = $this->deliveredOnlineOrder('1400');
        $this->withdraw((int) $first->seller_payout_paise - 40000);

        $this->travel(8)->days();
        $this->assertSame(['built' => 0, 'skipped' => 1], app(RunWeeklySettlementsAction::class)->run());

        $second = $this->deliveredOnlineOrder('1400');
        $this->travel(8)->days();
        $this->assertSame(['built' => 1, 'skipped' => 0], app(RunWeeklySettlementsAction::class)->run());

        $payout = Payout::query()->sole();
        $this->assertSame(2, (int) $payout->orders_count);
        $this->assertSame(40000 + (int) $second->seller_payout_paise, (int) $payout->net_paise);
        $this->assertSame((int) $first->seller_payout_paise - 40000, $payout->reduction()->toPaise());
    }

    /** What the old weekly job left on live: a pending settlement of a COD order. */
    public function test_an_old_pending_cod_settlement_cannot_be_marked_paid(): void
    {
        $cod = $this->deliveredCodOrder('1900');
        $payout = $this->oldSettlementOf($cod);

        $this->statement($payout)
            ->assertSee('Do not send this money.')->assertDontSee('is owed to')->assertDontSee('Confirm the transfer')
            ->set('reference', 'NEFT-1234')->call('markPaid')
            ->assertOk()->assertSee('wallet has only ₹0.00 to pay out');

        $this->assertSame([PayoutStatus::Pending, null, null], [$payout->refresh()->status, $payout->reference, $payout->paid_at]);
        $this->assertSame(0, SellerLedgerEntry::query()->whereNotNull('payout_id')->count());
    }

    /** Commission that falls due after the settlement was built holds it back until the wallet covers it again. */
    public function test_a_settlement_waits_when_the_wallet_fell_below_it(): void
    {
        $this->deliveredOnlineOrder('1400');
        $payout = $this->settle();
        $this->deliveredCodOrder('1900');

        $this->statement($payout)->assertSee('Do not send this money.');

        $this->deliveredOnlineOrder('1400');
        $this->statement($payout)->assertDontSee('Do not send this money.')
            ->call('openTransfer')->set('reference', 'NEFT-1234')->call('markPaid')->assertHasNoErrors();
        $this->assertTrue($payout->refresh()->isPaid());
    }

    /** Held money is neither settled nor counted against what is. */
    public function test_an_order_in_its_return_window_stays_out_and_changes_nothing(): void
    {
        $free = $this->deliveredOnlineOrder('1400');
        config(['refunds.window_days' => 2]);
        $this->travel(3)->days();
        $held = $this->deliveredOnlineOrder('900');

        $payout = $this->settle(IstDate::today()->subDays(3));

        $this->assertSame([(int) $free->id], $payout->lines->pluck('order_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame([(int) $free->seller_payout_paise, 0], [(int) $payout->net_paise, $payout->reduction()->toPaise()]);
        $this->assertSame((int) $held->seller_payout_paise, $this->summary()->onHold->toPaise());
    }

    /** Delivered before the wallet existed (10-12-2026): paid online, but with no wallet credit. */
    public function test_an_online_sale_from_before_the_wallet_is_left_alone_not_swallowed(): void
    {
        $old = $this->deliveredOnlineOrder('1400');
        SellerLedgerEntry::query()->where('order_id', $old->id)->delete();
        $this->assertSame([], app(PayoutRepositoryContract::class)->settleableStoreOptions());

        $new = $this->deliveredOnlineOrder('900');
        $payout = $this->settle();

        $this->assertSame((int) $new->id, (int) $payout->lines()->sole()->order_id);
        $this->assertSame([(int) $new->seller_payout_paise, 0], [(int) $payout->net_paise, $payout->reduction()->toPaise()]);
        $this->assertNull($old->payoutLine()->first());
    }

    private function openRun(): Testable
    {
        $today = IstDate::today()->format(IstDate::INPUT_DATE);

        return Livewire::test(SettlementRun::class)->set('form.seller_id', (string) $this->store->id)
            ->set('form.period_from', $today)->set('form.period_to', $today);
    }

    private function settle(?\DateTimeInterface $from = null): Payout
    {
        return app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between(
            ($from ?? IstDate::today())->format(IstDate::INPUT_DATE), IstDate::today()->format(IstDate::INPUT_DATE),
        ));
    }

    /** Built as BuildSettlementAction did before 23/12/2026: any delivered order, in full. */
    private function oldSettlementOf(Order $order): Payout
    {
        $line = PayoutLine::attributesFrom($order);
        $payout = Payout::query()->create([
            'seller_id' => $this->store->id, 'period_start' => IstDate::today()->format('Y-m-d'), 'period_end' => IstDate::today()->format('Y-m-d'),
            'orders_count' => 1, 'gross_paise' => $line['gross_paise'], 'commission_paise' => $line['commission_paise'], 'net_paise' => $line['net_paise'],
        ]);
        $payout->lines()->create($line);

        return $payout;
    }

    private function statement(Payout $payout): Testable
    {
        return Livewire::test(PayoutStatement::class, ['id' => $payout->id]);
    }

    private function requestWithdrawal(int $paise): WithdrawalRequest
    {
        $this->saveBank();

        return app(RequestWithdrawalAction::class)->handle($this->store, Money::fromPaise($paise), $this->owner);
    }

    private function withdraw(int $paise): void
    {
        app(ApproveWithdrawalAction::class)->handle($this->requestWithdrawal($paise), $this->marketplaceAdmin, 'UTR-9988');
    }

    private function summary(): WalletSummary
    {
        return app(SellerWallet::class)->summary((int) $this->store->id);
    }

    private function rupees(int $paise): string
    {
        return Money::fromPaise($paise)->format();
    }
}
