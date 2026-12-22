<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Enums\ItemStatus;
use App\Enums\ServiceLocation;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Booking;
use App\Models\ProviderSlot;
use App\Models\User;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Account\Livewire\MobileCodeSignIn;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Livewire\BookingForm;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Modules\Customer\Shell\SignIn\ContinueHeldBooking;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\CompletesRegisterCode;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * A guest's service choices (package, date, time) are held through sign-in
 * for 45 minutes and come back on the first booking step. Nothing is booked
 * until the customer presses confirm.
 *
 *   php artisan test --filter=HeldServiceBookingSmokeTest
 */
final class HeldServiceBookingSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use CompletesRegisterCode;
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        Mail::fake();
        $this->buildServiceProvider('held-booking');
        $this->date = IstDate::today()->addDays(2)->format('Y-m-d');
    }

    public function test_email_sign_in_brings_the_choices_back_and_only_confirm_books(): void
    {
        $this->guestBooks();
        $this->get(route('customer.login'))->assertSee('continue with your booking');

        $this->signInWithEmail()->assertRedirect($this->bookStep());
        $this->assertKept();

        Livewire::test(BookingForm::class, ['id' => $this->service->id])
            ->assertSet('packageId', $this->deep->id)
            ->call('continue')->assertRedirect(route('customer.book.time', ['id' => $this->service->id]));
        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->assertSet('date', $this->date)->assertSet('time', '13:00')
            ->call('continue')->assertRedirect(route('customer.book.review', ['id' => $this->service->id]));
        $this->assertSame(0, Booking::query()->count(), 'Nothing is booked before confirm.');

        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])->call('confirm')->assertHasNoErrors();

        $booking = Booking::query()->sole();
        $this->assertSame((int) $this->customer->id, (int) $booking->customer_id);
        $this->assertSame((int) $this->deep->id, (int) $booking->package_item_id);
        $this->assertTrue($this->at('13:00')->equalTo(CarbonImmutable::parse($booking->starts_at, IstDate::TIMEZONE)));
    }

    public function test_a_mobile_code_brings_the_choices_back(): void
    {
        $this->guestBooks();

        $screen = Livewire::withHeaders(['Referer' => route('customer.login')])
            ->test(MobileCodeSignIn::class)->set('phone', '98111 22233')->call('sendCode');
        $screen->set('code', $this->lastCode())->call('verify')->assertRedirect($this->bookStep());

        $this->assertAuthenticatedAs($this->customer);
        $this->assertKept();
    }

    public function test_a_new_account_brings_the_choices_back(): void
    {
        $this->guestBooks();

        $screen = Livewire::test(LoginRegister::class)->call('setMode', 'register');
        foreach (['phone' => '9811100088', 'name' => 'Fresh Booker', 'email' => 'fresh@example.com',
            'password' => 'secret-password', 'passwordConfirmation' => 'secret-password'] as $field => $value) {
            $screen->set($field, $value);
        }
        $this->sendAndVerifyRegisterCode($screen)->assertRedirect($this->bookStep());

        $this->assertSame('fresh@example.com', Auth::user()?->email);
        $this->assertKept();
    }

    public function test_a_slot_taken_meanwhile_keeps_the_rest_and_asks_for_another_time(): void
    {
        $this->guestBooks();
        $this->bookFor($this->stranger(), '13:00');

        $this->signInWithEmail()->assertRedirect($this->bookStep());

        $notice = session(ContinueAfterSignIn::NOTICE);
        $this->assertTrue($notice['failed']);
        $this->assertStringContainsString('That slot was just taken. Please pick another.', $notice['message']);
        $this->assertSame((int) $this->deep->id, app(BookingDraft::class)->packageId($this->service->id));

        Livewire::test(BookingForm::class, ['id' => $this->service->id])->call('continue');
        Livewire::test(BookingSlot::class, ['id' => $this->service->id])
            ->assertSet('date', $this->date)->assertSet('time', '')
            ->assertSee('That slot was just taken. Please pick another.');
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_a_break_added_meanwhile_gives_its_own_reason(): void
    {
        ProviderSlot::query()->delete();
        foreach ([9, 10, 11, 12, 13, 14, 15, 16, 17] as $hour) {
            ProviderSlot::query()->create([
                'seller_id' => $this->store->id, 'weekday' => $this->at('09:00')->isoWeekday(),
                'starts_at' => sprintf('%02d:00:00', $hour), 'duration_minutes' => 60, 'capacity' => 1,
            ]);
        }
        $this->guestBooks($this->basic->id, '11:00');
        ProviderSlot::query()->where('starts_at', '13:00:00')->delete();

        $this->signInWithEmail()->assertRedirect($this->bookStep());

        $this->assertStringContainsString('The provider has a break from 01:00 PM to 02:00 PM', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->assertSame((int) $this->basic->id, app(BookingDraft::class)->packageId($this->service->id));
    }

    public function test_a_withdrawn_service_gets_a_message_not_an_error_page(): void
    {
        $this->guestBooks();
        $this->service->forceFill(['status' => ItemStatus::Draft])->save();

        $this->signInWithEmail()->assertRedirect(route('customer.services'));

        $this->assertSame('That service is no longer available. Please choose another.', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->get(route('customer.services'))->assertOk()->assertSee('That service is no longer available.');
        $this->assertSame([], app(BookingDraft::class)->get($this->service->id));
    }

    public function test_after_45_minutes_nothing_is_kept_or_booked(): void
    {
        $this->guestBooks();
        // The sign-in screen opened at once, and was left open.
        $screen = Livewire::test(LoginRegister::class)->assertSee('continue with your booking');
        $this->travel(46)->minutes();

        $screen->set('via', 'email')->set('email', $this->customer->email)->set('password', 'password')
            ->call('signIn')->assertRedirect(route('customer.services.show', ['id' => $this->service->id]));

        $this->assertStringContainsString('were not kept', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->assertSame([], app(BookingDraft::class)->get($this->service->id));
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_signing_out_forgets_the_hold(): void
    {
        $this->guestBooks();

        $this->actingAs($this->customer)->post(route('customer.logout'))->assertRedirect(route('customer.home'));

        $this->assertFalse(app(PendingBooking::class)->isWaiting());
        $this->assertNull(app(PendingBooking::class)->take());
    }

    public function test_the_header_sign_in_from_another_page_drops_the_hold(): void
    {
        $this->guestBooks();
        $this->travel(3)->minutes();

        $this->signInWithEmail(referer: route('customer.home'))->assertRedirect(route('customer.home'));

        $this->assertNull(session(ContinueAfterSignIn::NOTICE));
        $this->assertSame([], app(BookingDraft::class)->get($this->service->id));
    }

    public function test_another_customers_data_is_untouched(): void
    {
        $stranger = $this->stranger();
        $theirs = $this->bookFor($stranger, '09:00');
        $this->guestBooks();

        $this->signInWithEmail()->assertRedirect($this->bookStep());

        $this->assertSame(1, Booking::query()->count());
        $this->assertSame((int) $stranger->id, (int) $theirs->fresh()->customer_id);
        $this->assertSame($theirs->status, $theirs->fresh()->status);
        $this->assertArrayNotHasKey('address_id', app(BookingDraft::class)->get($this->service->id));
    }

    /* ------------------------------------------------------------- helpers */

    /** A guest picks a package (Premium), a date and a time (01:00 PM), then presses Book Now. */
    private function guestBooks(?int $packageId = null, string $time = '13:00'): void
    {
        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->call('selectPackage', $packageId ?? $this->deep->id)
            ->set('date', $this->date)
            ->call('selectSlot', $time)
            ->call('bookNow')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.login'));

        $this->assertGuest();
        $this->assertSame([], app(BookingDraft::class)->get($this->service->id), 'Held, not drafted, until sign-in.');
    }

    private function signInWithEmail(?string $referer = null): Testable
    {
        return ($referer === null ? Livewire::getFacadeRoot() : Livewire::withHeaders(['Referer' => $referer]))
            ->test(LoginRegister::class)
            ->set('via', 'email')
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn');
    }

    private function assertKept(): void
    {
        $this->assertSame(ContinueHeldBooking::KEPT, session(ContinueAfterSignIn::NOTICE)['message']);
        $draft = app(BookingDraft::class);
        $this->assertSame((int) $this->deep->id, $draft->packageId($this->service->id));
        $this->assertTrue($this->at('13:00')->equalTo($draft->startsAt($this->service->id)));
        $this->assertSame(0, Booking::query()->count());
    }

    private function bookFor(User $customer, string $time): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: (int) $customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: (int) Address::query()->where('customer_id', $customer->id)->value('id'),
            startsAt: $this->at($time),
        ));
    }

    /** Another customer, with an address in the provider's zone. */
    private function stranger(): User
    {
        $stranger = User::query()->create([
            'name' => 'Stranger', 'email' => 'stranger@zooneone.test', 'phone' => '9811100055',
            'password' => 'password', 'role' => UserRole::Customer, 'is_active' => true,
        ]);
        (new Address)->forceFill([
            'customer_id' => $stranger->id, 'label' => 'Home', 'contact_name' => 'Stranger',
            'contact_phone' => '9811100055', 'address_line' => '14 MG Road', 'city' => 'Pune',
            'pincode' => '411001', 'lat' => '18.5210000', 'lng' => '73.8570000', 'is_default' => true,
        ])->save();

        return $stranger;
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', "{$this->date} {$time}", IstDate::TIMEZONE);
    }

    private function bookStep(): string
    {
        return route('customer.book', ['id' => $this->service->id]);
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) end($this->sentToEngine)['message'], $m);

        return $m[1];
    }
}
