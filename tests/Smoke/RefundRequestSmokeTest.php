<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Refund\ApproveRefundRequestAction;
use App\Actions\Refund\RequestRefundAction;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Enums\RefundRequestStatus;
use App\Enums\RefundRequestType;
use App\Exceptions\RefundBlockedException;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Refund\Livewire\RefundRequestList;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Customer\Order\Livewire\OrderReturns;
use Modules\Seller\Order\Livewire\RefundRequests;
use Tests\Smoke\Concerns\DrivesCustomerOrders;
use Tests\TestCase;

/**
 * Refund / return requests: the customer raises one inside the window, the
 * seller sees only their own, the admin approves (part refund allowed) or
 * rejects, and approval lands the order at Refunded.
 *
 *   php artisan test --testsuite=Smoke
 */
final class RefundRequestSmokeTest extends TestCase
{
    use DrivesCustomerOrders;
    use RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->buildOrderFixture('smoke-refunds');
        $this->item = $this->makePublishedItem();
    }

    public function test_a_customer_requests_a_refund_with_a_photo(): void
    {
        $order = $this->deliveredOrder();

        Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $order->id])
            ->assertSee('Start a return or refund request')
            ->set('include.'.$order->lines()->value('id'), true)
            ->call('submit')
            ->assertHasErrors(['reason' => 'required', 'note' => 'required'])
            ->set('reason', RefundReason::Damaged->value)
            ->set('note', 'The box arrived crushed and leaking.')
            ->set('photo', UploadedFile::fake()->image('box.jpg'))
            ->call('submit')
            ->assertHasNoErrors();

        $request = RefundRequest::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(RefundRequestStatus::Pending, $request->status);
        $this->assertSame($this->store->id, (int) $request->seller_id);
        Storage::disk('local')->assertExists($request->photo_path);
    }

    public function test_a_non_image_photo_is_refused(): void
    {
        $order = $this->deliveredOrder();

        Livewire::actingAs($this->customer)
            ->test(OrderReturns::class, ['id' => $order->id])
            ->set('include.'.$order->lines()->value('id'), true)
            ->set('reason', RefundReason::Damaged->value)
            ->set('note', 'The box arrived crushed and leaking.')
            ->set('photo', UploadedFile::fake()->create('evil.php', 10, 'application/x-php'))
            ->call('submit')
            ->assertHasErrors(['photo' => 'mimes']);

        $this->assertSame(0, RefundRequest::query()->count());
    }

    /** Over Livewire's 12 MB temporary limit: the field's own limit, and no request without the photo. */
    public function test_a_photo_that_failed_to_upload_holds_the_request_back(): void
    {
        $order = $this->deliveredOrder();
        $line = $order->lines->first();

        Livewire::actingAs($this->customer)->test(OrderReturns::class, ['id' => $order->id])
            ->set("include.{$line->id}", true)
            ->set('reason', RefundReason::cases()[0]->value)
            ->set('note', 'The box arrived open and wet.')
            ->set('photo', UploadedFile::fake()->create('huge.jpg', 13000, 'image/jpeg'))
            ->assertSee('It must be 10 MB or smaller.')
            ->call('submit')->assertHasErrors('photo')->assertSee('Remove this file')
            ->tap(fn () => $this->assertSame(0, RefundRequest::query()->count()))
            ->call('clearFailedUpload', 'photo')
            ->call('submit')->assertHasNoErrors();

        $this->assertNull(RefundRequest::query()->sole()->photo_path);
    }

    public function test_the_window_closes_after_the_configured_days(): void
    {
        config(['refunds.window_days' => 2]);
        $order = $this->deliveredOrder();
        $order->forceFill(['delivered_at' => now()->subDays(3)])->save();

        $this->expectException(RefundBlockedException::class);

        app(RequestRefundAction::class)->handle($order->refresh(), $this->customer, RefundRequestType::RefundOnly, RefundReason::Other, $this->allLines($order->refresh()), 'Too late now');
    }

    public function test_only_delivered_orders_and_only_once(): void
    {
        $placed = $this->makePlacedOrder([[$this->item, 1]]);

        try {
            app(RequestRefundAction::class)->handle($placed, $this->customer, RefundRequestType::RefundOnly, RefundReason::Other, $this->allLines($placed), 'Not delivered');
            $this->fail('A placed order must not be refundable.');
        } catch (RefundBlockedException) {
        }

        $order = $this->deliveredOrder();
        app(RequestRefundAction::class)->handle($order, $this->customer, RefundRequestType::RefundOnly, RefundReason::Other, $this->allLines($order), 'First request');

        $this->expectException(RefundBlockedException::class);
        app(RequestRefundAction::class)->handle($order->refresh(), $this->customer, RefundRequestType::RefundOnly, RefundReason::Other, $this->allLines($order->refresh()), 'Second request');
    }

    public function test_admin_approves_a_part_refund_and_the_order_is_refunded(): void
    {
        $request = $this->requestOn($this->deliveredOrder());
        $total = (int) $request->order->grand_total_paise;

        $this->actingAs($this->marketplaceAdmin);
        $this->get(route('admin.refund.index'))->assertOk();
        Livewire::test(RefundRequestList::class)->assertSee($request->order->order_number);

        Livewire::test(RefundRequestReview::class, ['id' => $request->id])
            ->call('openMode', 'approve')
            ->set('amountRupees', Money::fromPaise($total + 100)->toRupees())
            ->call('approve')
            ->assertHasErrors('amountRupees')
            ->set('amountRupees', '50.25')
            ->call('approve')
            ->assertHasNoErrors();

        $request->refresh();
        $this->assertSame(RefundRequestStatus::Approved, $request->status);
        $this->assertSame(5025, $request->approved_paise);
        $this->assertSame(OrderStatus::Refunded, $request->order->refresh()->status);
        $this->assertSame($this->marketplaceAdmin->id, (int) $request->order->status_changed_by);
    }

    public function test_admin_rejects_with_a_reason_and_cannot_decide_twice(): void
    {
        $request = $this->requestOn($this->deliveredOrder());
        $this->actingAs($this->marketplaceAdmin);

        Livewire::test(RefundRequestReview::class, ['id' => $request->id])
            ->call('openMode', 'reject')
            ->call('reject')
            ->assertHasErrors(['decisionNote' => 'required'])
            ->set('decisionNote', 'Photo shows the item intact.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->assertSame(RefundRequestStatus::Rejected, $request->refresh()->status);
        $this->assertSame(OrderStatus::Delivered, $request->order->refresh()->status);

        $this->expectException(RefundBlockedException::class);
        app(ApproveRefundRequestAction::class)->handle($request, Money::fromPaise(100), $this->marketplaceAdmin);
    }

    public function test_the_seller_sees_only_their_own_requests(): void
    {
        $own = $this->requestOn($this->deliveredOrder());
        $rival = $this->rivalRequest();

        $this->actingAs($this->owner);
        $this->get(route('seller.order.refunds'))->assertOk();

        Livewire::test(RefundRequests::class)
            ->assertSee($own->order->order_number)
            ->assertDontSee($rival->order->order_number);

        // A rival store's photo id is a 404, not a download.
        $this->get(route('seller.order.refund-photo', ['id' => $rival->id]))->assertNotFound();
    }

    public function test_non_admins_cannot_reach_the_refund_console(): void
    {
        $request = $this->requestOn($this->deliveredOrder());

        $this->actingAs($this->owner)->get(route('admin.refund.show', ['id' => $request->id]))->assertForbidden();
        $this->actingAs($this->customer)->get(route('admin.refund.index'))->assertForbidden();
    }

    private function deliveredOrder(): Order
    {
        $order = $this->makePlacedOrder([[$this->item, 1]]);
        $this->walkToDelivered($order);

        return $order->refresh();
    }

    private function requestOn(Order $order): RefundRequest
    {
        return app(RequestRefundAction::class)
            ->handle($order, $this->customer, RefundRequestType::RefundOnly, RefundReason::WrongItem, $this->allLines($order), 'Got the wrong pack entirely.')
            ->load('order');
    }

    /** @return array<int, int> every line of the order at its full quantity */
    private function allLines(Order $order): array
    {
        return $order->lines()->pluck('quantity', 'id')->map(fn ($qty): int => (int) $qty)->all();
    }

    private function rivalRequest(): RefundRequest
    {
        $order = $this->makeRivalOrder('smoke-refunds');
        $request = new RefundRequest([
            'order_id' => $order->id,
            'customer_id' => $this->customer->id,
            'seller_id' => $order->seller_id,
            'reason' => RefundReason::Other->value,
            'note' => 'Rival store request',
        ]);
        $request->forceFill(['photo_path' => 'refund-photos/'.$order->id.'/x.jpg'])->save();

        return $request->load('order');
    }

    /** The gateway sends back whole payments only, so the screen says so before anyone submits. */
    public function test_an_online_order_states_the_full_refund_rule_and_keeps_the_form_open(): void
    {
        $order = $this->deliveredOrder();
        $payment = Payment::query()->create([
            'order_id' => $order->id, 'gateway' => 'razorpay', 'gateway_order_id' => 'order_full', 'amount_paise' => $order->grand_total_paise,
        ]);
        $payment->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $request = $this->requestOn($order);
        $full = $order->grandTotal();

        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $request->id])
            ->assertSee('only a full refund of '.$full->format())
            ->assertDontSee('A part refund is allowed')
            ->call('openMode', 'approve')
            ->assertSet('amountRupees', $full->toRupees())
            ->assertSee('the refund must be the full '.$full->format())
            ->set('amountRupees', '50.25')
            ->call('approve')
            ->assertHasErrors('amountRupees')
            ->assertSee('an online payment can only be refunded in full')
            ->assertSet('mode', 'approve')
            ->assertNoRedirect();

        $this->assertTrue($request->refresh()->isPending());
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
    }

    public function test_a_cash_order_says_a_part_refund_is_allowed(): void
    {
        $request = $this->requestOn($this->deliveredOrder());

        Livewire::actingAs($this->marketplaceAdmin)->test(RefundRequestReview::class, ['id' => $request->id])
            ->assertSee('A part refund is allowed, up to '.$request->order->grandTotal()->format())
            ->assertDontSee('only a full refund');
    }
}
