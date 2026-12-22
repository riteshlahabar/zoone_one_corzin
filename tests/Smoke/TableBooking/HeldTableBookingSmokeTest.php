<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Enums\TableBookingStatus;
use App\Models\Payment;
use App\Models\TableBooking;
use App\Payment\Gateways\SimulatedGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;
use Modules\Customer\Checkout\Livewire\PayPage;
use Modules\Customer\Shell\SignIn\ContinueHeldBooking;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\TableBooking\Livewire\BookTable;
use Tests\Smoke\Concerns\CompletesRegisterCode;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * A guest's table choices (date, time, guests, table only or with dishes)
 * are held through sign-in for 45 minutes and fill the table form again.
 * Nothing is booked or paid until the customer presses the button.
 *
 *   php artisan test --filter=HeldTableBookingSmokeTest
 */
final class HeldTableBookingSmokeTest extends TestCase
{
    use CompletesRegisterCode;
    use FakesWhatsAppEngine;
    use HoldsATableAsGuest;
    use PaysForTables;
    use RefreshDatabase;
    use SetsUpARestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        $this->setUpRestaurant();
        $this->useSimulatedGateway();
        $this->diner->forceFill(['phone' => '9811122233'])->save();
    }

    public function test_table_only_with_a_charge_comes_back_after_a_mobile_code_and_is_paid(): void
    {
        $this->charge('T1', 100);
        $this->guestBooks();
        $this->get(route('customer.login'))->assertOk()
            ->assertSee('Sign in or register to continue with your booking. Your choices are kept.');

        $screen = Livewire::withHeaders(['Referer' => route('customer.login')])
            ->test(MobileCodeSignIn::class)->set('phone', '98111 22233')->call('sendCode');
        $screen->set('code', $this->lastRegisterCode())->call('verify')->assertRedirect($this->formUrl());

        $this->assertAuthenticatedAs($this->diner);
        $this->assertSame(['message' => ContinueHeldBooking::KEPT, 'failed' => false, 'option' => null], $this->notice());
        $form = $this->keptForm()
            ->assertSet('date', '2026-12-22')->assertSet('time', '19:00')->assertSet('guests', '2')->assertSet('order', 'table')
            ->assertSet('contactName', 'Asha')->assertSet('contactPhone', '9811122233')
            ->assertSee(['Table booking charge', '₹100.00', 'Continue to payment']);
        $this->assertSame(0, TableBooking::query()->count(), 'Nothing is booked before the button.');

        $form->call('book')->assertHasNoErrors();
        $booking = TableBooking::query()->sole();
        $form->assertRedirect(route('customer.pay', ['reference' => $booking->reference]));
        $this->assertSame([(int) $this->diner->id, 10000, TableBookingStatus::PendingPayment], [(int) $booking->customer_id, $booking->total_paise, $booking->status]);

        Livewire::test(PayPage::class, ['reference' => $booking->reference])->call('pay')->assertDispatched('zo-pay-open');
        $orderId = (string) Payment::query()->where('table_booking_id', $booking->id)->sole()->gateway_order_id;
        $paid = SimulatedGateway::paymentFor($orderId);
        Livewire::test(PayPage::class, ['reference' => $booking->reference])
            ->call('confirm', $orderId, $paid['payment_id'], $paid['signature'])
            ->assertRedirect(route('customer.table.show', ['id' => $booking->id]));
        $this->assertSame(TableBookingStatus::Requested, $booking->refresh()->status);
    }

    public function test_table_and_food_come_back_after_a_new_account_with_its_whatsapp_code(): void
    {
        $paneer = $this->dish('Paneer Tikka', 250);
        $naan = $this->dish('Butter Naan', 60);
        $this->guestBooks(time: '20:30', plates: [$paneer->id => 2, $naan->id => 3], guests: '4');

        $screen = Livewire::test(LoginRegister::class)->assertSee('continue with your booking')->call('setMode', 'register');
        foreach (['phone' => '9811100088', 'name' => 'Fresh Diner', 'email' => 'fresh@example.com',
            'password' => 'secret-password', 'passwordConfirmation' => 'secret-password'] as $field => $value) {
            $screen->set($field, $value);
        }
        $this->sendAndVerifyRegisterCode($screen)->assertHasNoErrors()->assertRedirect($this->formUrl());

        $this->assertSame('fresh@example.com', Auth::user()?->email);
        $this->assertSame(ContinueHeldBooking::KEPT, $this->notice()['message']);
        $this->keptForm()
            ->assertSet('order', 'food')->assertSet('plates', [$paneer->id => 2, $naan->id => 3])
            ->assertSet('date', '2026-12-22')->assertSet('time', '20:30')->assertSet('guests', '4')
            ->assertSet('contactName', 'Fresh Diner')->assertSet('contactPhone', '9811100088')
            ->assertSee(['Paneer Tikka · 1 plate', 'Butter Naan · 1 plate', '₹680.00', 'No table charge']);
        $this->assertSame(0, TableBooking::query()->count(), 'Nothing is booked before the button.');
    }

    public function test_email_sign_in_brings_the_choices_back_on_the_page(): void
    {
        $this->guestBooks(time: '12:00');

        $this->signInWithEmail()->assertRedirect($this->formUrl());

        $this->get($this->formUrl())->assertOk()
            ->assertSee(ContinueHeldBooking::KEPT)
            ->assertSee('Your table: 12:00 PM to 01:00 PM.')
            ->assertSee('id="contactPhone"', false);
        $this->assertSame(0, TableBooking::query()->count());
    }

    public function test_a_guest_is_told_what_to_fix_before_being_sent_to_sign_in(): void
    {
        $elsewhere = $this->dish('Elsewhere Thali', 90, store: $this->otherRestaurant());

        Livewire::test(BookTable::class, ['id' => $this->store->id])->set('date', '2026-12-22')
            ->call('book')->assertHasErrors('time')->assertNoRedirect()
            ->call('pickTime', '19:00')->set('order', 'food')->call('book')->assertHasErrors('dishes')->assertSee('Add at least one dish')
            ->set('plates', [$elsewhere->id => 1])->call('book')->assertHasErrors('dishes')->assertSee('not on this restaurant')
            ->assertNoRedirect();

        $this->assertFalse(app(PendingBooking::class)->isWaiting());
        $this->assertGuest();
    }
}
