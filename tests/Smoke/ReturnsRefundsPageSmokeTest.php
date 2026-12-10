<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Refund\RequestRefundAction;
use App\Actions\Refund\ResolveRefundRequestAction;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Exceptions\RefundBlockedException;
use App\Models\Item;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\SellerLedgerEntry;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Customer\Order\Livewire\OrderDetail;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Order\Livewire\RefundRequests;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * The Returns & Refunds page (/orders/{id}/returns): item selection with
 * quantities, request type, live summary, the stored lines and requested
 * amount, and the admin's approve pre-fill / resolve-without-refund.
 *
 *   php artisan test --testsuite=Smoke --filter=ReturnsRefundsPageSmokeTest
 */
final class ReturnsRefundsPageSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $rice;

    private Item $dal;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildOrderFixture('smoke-returns');
        $this->rice = $this->makePublishedItem('Basmati rice', '200');
        $this->dal = $this->makePublishedItem('Toor dal', '150');
        $this->store->forceFill(['return_policy' => 'Unopened packs within 2 days.'])->save();
    }

    public function test_the_page_renders_for_an_eligible_order_and_order_detail_links_to_it(): void
    {
        $order = $this->deliveredOrder();

        $this->actingAs($this->customer)
            ->get(route('customer.order.returns', ['id' => $order->id]))
            ->assertOk()
            ->assertSee('Start a return or refund request')
            ->assertSee('Basmati rice')
            ->assertSee('Toor dal')
            ->assertSee('Unopened packs within 2 days.')
            ->assertSee('Report missing item')
            ->assertSee('Size or fit issue');

        Livewire::actingAs($this->customer)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee('Return or refund')
            ->assertSee(route('customer.order.returns', ['id' => $order->id]));
    }

    public function test_another_customers_order_is_a_404_and_ineligible_orders_show_a_message(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.order.returns', ['id' => $this->makeStrangersOrder()->id]))
            ->assertNotFound();

        $placed = $this->makePlacedOrder([[$this->rice, 1]]);
        Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $placed->id])
            ->assertSee('Returns are not open for this order')
            ->assertDontSee('Submit request')
            ->set('include.'.$placed->lines()->value('id'), true)
            ->set('reason', RefundReason::Other->value)
            ->set('note', 'Trying anyway on a placed order.')
            ->call('submit');

        $late = $this->deliveredOrder();
        $late->forceFill(['delivered_at' => now()->subDays(5)])->save();
        Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $late->id])
            ->assertSee('return window for this order closed');

        $this->assertSame(0, RefundRequest::query()->count());
    }

    public function test_items_and_quantities_are_validated_and_the_summary_is_live(): void
    {
        $order = $this->deliveredOrder();
        [$riceLine, $dalLine] = $order->lines()->orderBy('id')->get()->all();
        // A ₹30 coupon share on the rice line: 3 packs paid ₹570.
        $riceLine->forceFill(['discount_paise' => 3000])->save();

        $page = Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $order->id])
            ->set('reason', RefundReason::Damaged->value)
            ->set('note', 'Two of the rice packs were torn open.')
            ->call('submit')
            ->assertHasErrors(['include'])
            ->assertDispatched('crud-focus-invalid', field: 'include');

        $page->set("include.{$riceLine->id}", true)
            ->set("quantities.{$riceLine->id}", 5)
            ->call('submit')
            ->assertHasErrors(["quantities.{$riceLine->id}" => 'max'])
            ->set("quantities.{$riceLine->id}", 0)
            ->call('submit')
            ->assertHasErrors(["quantities.{$riceLine->id}" => 'min']);

        // 2 of 3 rice = ₹570 × 2/3 = ₹380, + the whole dal line (₹150) = ₹530.
        $page->set("quantities.{$riceLine->id}", 2)
            ->set("include.{$dalLine->id}", true)
            ->assertSee(Money::fromPaise(53000)->format())
            ->assertSee('2 items')
            ->set('requestType', RefundRequestType::ReturnRefund->value)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.order.returns', ['id' => $order->id]));

        $request = RefundRequest::query()->where('order_id', $order->id)->sole();
        $this->assertSame(RefundRequestType::ReturnRefund, $request->request_type);
        $this->assertSame(53000, $request->requestedAmount()->toPaise());
        $this->assertSame([2, 1], $request->lines()->orderBy('order_line_id')->pluck('qty')->all());

        // Success state on both screens.
        $this->actingAs($this->customer)
            ->get(route('customer.order.returns', ['id' => $order->id]))
            ->assertSee("Request #{$request->id}")
            ->assertSee(RefundRequestStatus::Pending->label());
        Livewire::actingAs($this->customer)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->assertSee("Request #{$request->id}");
    }

    public function test_each_request_type_is_stored_and_a_foreign_line_is_refused(): void
    {
        foreach (RefundRequestType::cases() as $type) {
            $order = $this->deliveredOrder();
            $request = app(RequestRefundAction::class)->handle(
                $order, $this->customer, $type, RefundReason::Other,
                [$order->lines()->value('id') => 1], 'Stored type check.',
            );
            $this->assertSame($type, $request->refresh()->request_type);
        }

        $order = $this->deliveredOrder();
        $foreign = $this->deliveredOrder()->lines()->value('id');

        $this->expectException(RefundBlockedException::class);
        app(RequestRefundAction::class)->handle(
            $order, $this->customer, RefundRequestType::RefundOnly, RefundReason::Other, [$foreign => 1], 'Wrong line.',
        );
    }

    public function test_resolve_without_refund_keeps_the_order_delivered_and_posts_nothing(): void
    {
        $order = $this->deliveredOrder();
        $request = $this->raise($order, RefundRequestType::Replacement);
        $ledgerRows = SellerLedgerEntry::query()->where('order_id', $order->id)->count();

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(RefundRequestReview::class, ['id' => $request->id])
            ->assertSee('Resolve without refund')
            ->call('openMode', 'resolve')
            ->call('resolve')
            ->assertHasErrors(['decisionNote' => 'required'])
            ->set('decisionNote', 'Store resent a fresh pack today.')
            ->call('resolve')
            ->assertHasNoErrors();

        $this->assertSame(RefundRequestStatus::Resolved, $request->refresh()->status);
        $this->assertNull($request->approved_paise);
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame($ledgerRows, SellerLedgerEntry::query()->where('order_id', $order->id)->count());

        // A refund-type request cannot be resolved without a refund.
        $refundOnly = $this->raise($this->deliveredOrder(), RefundRequestType::RefundOnly);
        $this->expectException(RefundBlockedException::class);
        app(ResolveRefundRequestAction::class)->handle($refundOnly, $this->marketplaceAdmin, 'Not allowed here.');
    }

    public function test_admin_approve_prefills_the_requested_amount_and_seller_sees_it(): void
    {
        $order = $this->deliveredOrder();
        $request = $this->raise($order, RefundRequestType::RefundOnly, [$order->lines()->orderBy('id')->value('id') => 1]);

        Livewire::actingAs($this->marketplaceAdmin)
            ->test(RefundRequestReview::class, ['id' => $request->id])
            ->assertSee('Refund only')
            ->assertSee('Basmati rice')
            ->assertDontSee('Resolve without refund')
            ->call('openMode', 'approve')
            ->assertSet('amountRupees', Money::fromPaise(20000)->toRupees())
            ->call('approve')
            ->assertHasNoErrors();

        $this->assertSame(20000, $request->refresh()->approved_paise);
        $this->assertSame(OrderStatus::Refunded, $order->refresh()->status);

        $this->actingAs($this->owner);
        Livewire::test(RefundRequests::class)
            ->assertSee('Refund only')
            ->assertSee(Money::fromPaise(20000)->format());
    }

    /** 3 × rice (₹200) and 1 × dal (₹150), walked to Delivered as COD. */
    private function deliveredOrder(): Order
    {
        $order = $this->makePlacedOrder([[$this->rice, 3], [$this->dal, 1]]);
        $this->walkToDelivered($order);

        return $order->refresh();
    }

    /** @param  array<int, int>|null  $quantities */
    private function raise(Order $order, RefundRequestType $type, ?array $quantities = null): RefundRequest
    {
        return app(RequestRefundAction::class)->handle(
            $order, $this->customer, $type, RefundReason::MissingItem,
            $quantities ?? $order->lines()->pluck('quantity', 'id')->all(),
            'One pack was not in the bag.',
        );
    }
}
