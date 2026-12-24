<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Payment\CancelUnpaidAction;
use App\Actions\Payment\ConfirmCheckoutPaymentAction;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Payment\Livewire\PayNow;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Modules\Customer\TableBooking\Livewire\TableBookingPage;
use Tests\TestCase;

/**
 * Table bookings: the button opens the payment there and then. Paid or
 * closed, the customer lands on the booking; unpaid, it has Pay now.
 *
 *   php artisan test --filter=DirectTablePaymentSmokeTest
 */
final class DirectTablePaymentSmokeTest extends TestCase
{
    use PaysForTables, RefreshDatabase, SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
        $this->charge('T1', 100);
    }

    public function test_paying_with_food_goes_from_the_form_to_the_booking(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $page = $this->bookTable(fn (Testable $form) => $form->set('order', 'food')->call('addPlate', $paneer->id));
        $booking = TableBooking::query()->sole();
        $page->assertNoRedirect()->assertDispatched('zo-pay-open', fn (string $event, array $sent): bool => $sent['options']['amount'] === 25000
            && $sent['options']['description'] === 'Booking '.$booking->reference);

        // Pressed again while the payment is open: no second table is taken.
        $page->call('book')->assertNotDispatched('zo-pay-open');
        $this->assertSame(1, TableBooking::query()->count());

        $this->confirm($page)->assertRedirect(route('customer.table.show', ['id' => $booking->id]));
        $this->assertSame(TableBookingStatus::Requested, $booking->refresh()->status);
        $this->get(route('customer.table.show', ['id' => $booking->id]))->assertOk()
            ->assertSee('Payment received. Your booking was sent to the restaurant to accept.')->assertDontSeeLivewire(PayNow::class);
    }

    public function test_closing_the_window_keeps_the_reason_on_the_booking_until_it_is_paid(): void
    {
        $page = $this->bookTable();
        $booking = TableBooking::query()->sole();
        $page->call('paymentNotCompleted')->assertRedirect(route('customer.table.show', ['id' => $booking->id]));

        $shown = Livewire::test(TableBookingPage::class, ['id' => $booking->id])
            ->assertSee(['Payment not completed. Tap Pay now by', 'or the booking is cancelled.'])->assertSeeLivewire(PayNow::class);
        session()->forget('error');
        $shown->call('$refresh')->assertSee('Payment not completed.');

        // The webhook pays it while the page is open: its own refresh drops the message and the button.
        $payment = Payment::query()->sole();
        app(ConfirmCheckoutPaymentAction::class)->fromGateway((string) $payment->gateway_order_id, 'sim_pay_hook', (int) $payment->amount_paise);
        $shown->call('$refresh')->assertDontSee('Payment not completed.')->assertSee('Paid online ₹100.00');
    }

    public function test_paid_after_the_table_was_freed_is_said_and_refunded(): void
    {
        $page = $this->bookTable();
        $booking = TableBooking::query()->sole();
        $this->travel(CancelUnpaidAction::MINUTES + 1)->minutes();
        app(CancelUnpaidAction::class)->run();
        $this->assertSame(TableBookingStatus::Cancelled, $booking->refresh()->status);

        $this->confirm($page)->assertRedirect(route('customer.table.show', ['id' => $booking->id]));
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
        $this->get(route('customer.table.show', ['id' => $booking->id]))->assertSee('This booking was cancelled before your payment arrived.');
    }

    private function bookTable(?callable $change = null): Testable
    {
        $form = Livewire::actingAs($this->diner)->test(BookTable::class, ['id' => $this->store->id])
            ->set('contactPhone', '9811122233')->set('date', '2026-12-22')->call('pickTime', '19:00')
            ->set('table', (string) $this->tables['T1']->id);

        $this->get(route('customer.table.book', ['id' => $this->store->id]))->assertOk()->assertSee('zo-pay-open', false);

        return ($change === null ? $form : $change($form))->call('book')->assertHasNoErrors();
    }

    private function confirm(Testable $page): Testable
    {
        $gatewayOrderId = (string) Payment::query()->sole()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($gatewayOrderId);

        return $page->call('confirmPayment', $gatewayOrderId, $paid['payment_id'], $paid['signature']);
    }
}
