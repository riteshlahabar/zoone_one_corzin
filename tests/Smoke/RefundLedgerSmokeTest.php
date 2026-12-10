<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Wallet\RecordOrderRefundAction;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Models\RefundRequest;
use App\Models\SellerLedgerEntry;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Customer\Order\Livewire\OrderReturns;
use Tests\Smoke\Concerns\BuildsAWallet;
use Tests\TestCase;

/**
 * Cross-feature: refund requests (customer asks, admin approves) and the
 * seller wallet (OrderLedgerObserver reverses the delivery entry). Drives the
 * real screens end to end and checks the reversal posts exactly once.
 *
 *   php artisan test --testsuite=Smoke
 */
final class RefundLedgerSmokeTest extends TestCase
{
    use BuildsAWallet, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildOrderFixture('smoke-refund-ledger');
    }

    public function test_an_approved_return_reverses_the_delivery_entry_once(): void
    {
        $order = $this->deliveredCodOrder();

        $delivery = SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->where('type', LedgerEntryType::CommissionDue->value)
            ->sole();

        Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $order->id])
            ->set('include.'.$order->lines()->value('id'), true)
            ->set('reason', RefundReason::Damaged->value)
            ->set('note', 'The box arrived crushed and leaking.')
            ->call('submit')
            ->assertHasNoErrors();

        $request = RefundRequest::query()->where('order_id', $order->id)->sole();

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(RefundRequestReview::class, ['id' => $request->id])
            ->call('openMode', 'approve')
            ->set('amountRupees', Money::fromPaise((int) $order->grand_total_paise)->toRupees())
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);

        $refund = SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->where('type', LedgerEntryType::Refund->value)
            ->sole();
        $this->assertSame(LedgerDirection::Credit, $refund->direction);
        $this->assertSame((int) $delivery->amount_paise, (int) $refund->amount_paise);

        // A second pass (retry, double save) must not post again.
        app(RecordOrderRefundAction::class)->handle($order);
        $this->assertSame(1, SellerLedgerEntry::query()
            ->where('order_id', $order->id)
            ->where('type', LedgerEntryType::Refund->value)
            ->count());
    }
}
