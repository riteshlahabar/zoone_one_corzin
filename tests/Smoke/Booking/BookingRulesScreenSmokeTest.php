<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\ApproveRescheduleAction;
use App\Actions\Booking\RequestRescheduleAction;
use App\Actions\Seller\ApproveSellerAction;
use App\Booking\BookingChangeGate;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerBookingRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\ManageBooking;
use Modules\Seller\Booking\Livewire\BookingDetail;
use Modules\Seller\Booking\Livewire\BookingRulesForm;
use Modules\Seller\Shell\SellerMenu;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * The Booking rules screen, the provider's Cancel booking button, the rules
 * and closed notices the customer sees, and the per-store scoping.
 *
 *   php artisan test --testsuite=Smoke --filter=BookingRulesScreenSmokeTest
 */
final class BookingRulesScreenSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('rules-screen');
    }

    public function test_the_rules_screen_loads_saves_and_sits_in_the_menu(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('seller.booking.rules'))->assertOk()->assertSee('Booking rules')->assertSee('Cancellation cutoff');

        Livewire::test(BookingRulesForm::class)
            ->assertSet('cancelCutoffHours', 2)
            ->set('cancelCutoffHours', '24')->set('rescheduleCutoffHours', '0')->set('maxReschedules', '5')->set('providerCanCancel', false)
            ->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('seller_booking_rules', [
            'seller_id' => $this->store->id, 'cancel_cutoff_hours' => 24, 'reschedule_cutoff_hours' => 0,
            'max_reschedules' => 5, 'provider_can_cancel' => false,
        ]);

        $children = collect(app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true))
            ->firstWhere('label', 'Services')['children'];
        $this->assertContains('Booking rules', array_column($children, 'label'));
    }

    public function test_the_rules_screen_rejects_values_outside_the_options(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(BookingRulesForm::class)
            ->set('cancelCutoffHours', '3')->set('maxReschedules', '6')
            ->call('save')
            ->assertHasErrors(['cancelCutoffHours', 'maxReschedules'])
            ->assertDispatched('crud-focus-invalid', field: 'cancelCutoffHours');

        $this->assertDatabaseCount('seller_booking_rules', 0);
    }

    public function test_each_store_reads_and_saves_only_its_own_rules(): void
    {
        $this->rules(cancel: 12);
        [$otherOwner, $otherStore] = $this->otherStore();
        $this->actingAs($otherOwner);

        Livewire::test(BookingRulesForm::class)->assertSet('cancelCutoffHours', 2)
            ->set('cancelCutoffHours', '1')->call('save')->assertHasNoErrors();

        $this->assertSame(12, SellerBookingRule::query()->where('seller_id', $this->store->id)->value('cancel_cutoff_hours'));
        $this->assertSame(1, SellerBookingRule::query()->where('seller_id', $otherStore->id)->value('cancel_cutoff_hours'));
    }

    public function test_the_provider_cancels_from_the_detail_screen_with_a_reason(): void
    {
        $booking = $this->confirmedBooking();
        $this->actingAs($this->owner);
        $this->get(route('seller.booking.show', ['id' => $booking->id]))->assertOk()->assertSee('Cancel booking');

        Livewire::test(BookingDetail::class, ['id' => $booking->id])
            ->call('startCancel')->assertSet('cancelling', true)
            ->set('cancelReason', 'Hm')->call('cancelBooking')
            ->assertHasErrors(['cancelReason' => 'min'])->assertDispatched('crud-focus-invalid', field: 'cancelReason')
            ->set('cancelReason', 'Our technician is unwell today')->call('cancelBooking')
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);

        $this->actingAs($this->customer);
        foreach (['customer.booking', 'customer.booking.tracking'] as $name) {
            $this->get(route($name, ['id' => $booking->id]))->assertOk()
                ->assertSee('CANCELLED BY PROVIDER')->assertSee('Our technician is unwell today');
        }
    }

    public function test_provider_cancel_is_hidden_and_refused_when_the_rule_is_off(): void
    {
        $this->rules(providerCancel: false);
        $booking = $this->confirmedBooking();
        $this->actingAs($this->owner);

        $this->get(route('seller.booking.show', ['id' => $booking->id]))->assertOk()->assertDontSee('Confirm cancellation')->assertDontSee('Frees the slot');
        Livewire::test(BookingDetail::class, ['id' => $booking->id])->call('startCancel')->assertSet('cancelling', false)
            ->set('cancelReason', 'Our technician is unwell')->call('cancelBooking');

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_a_seller_cannot_act_on_another_stores_booking(): void
    {
        $booking = $this->confirmedBooking();
        [$otherOwner] = $this->otherStore();
        $this->actingAs($otherOwner);

        $this->get(route('seller.booking.show', ['id' => $booking->id]))->assertNotFound();
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_the_customer_sees_the_rules_at_checkout_and_on_manage(): void
    {
        $this->rules(cancel: 4, reschedule: 12, max: 3);
        $this->actingAs($this->customer);
        session()->put('booking_draft', [$this->service->id => [
            'package_id' => $this->basic->id, 'location' => 'at_customer', 'address_id' => $this->home->id,
            'starts_at' => $this->tomorrowAt('09:00')->toIso8601String(),
        ]]);

        $this->get(route('customer.book.review', ['id' => $this->service->id]))->assertOk()
            ->assertSee('booking rules')->assertSee('Free cancellation up to 4 hours before the start time.')
            ->assertSee('Up to 3 times rescheduled per booking, until 12 hours before the start time.');

        $booking = $this->confirmedBooking();
        $this->get(route('customer.booking.manage', ['id' => $booking->id]))->assertOk()
            ->assertSee('Free cancellation up to 4 hours')->assertSee('Reschedules used:');
    }

    public function test_closed_changes_hide_the_buttons_and_say_why(): void
    {
        $this->rules(cancel: 24, max: 1);
        $booking = $this->confirmedBooking();
        $booking = app(ApproveRescheduleAction::class)->handle(
            app(RequestRescheduleAction::class)->handle($booking, $this->tomorrowAt('17:00'), 'Not at home'),
        );
        $this->minutesBefore($booking, 23 * 60);
        $this->actingAs($this->customer);

        $this->get(route('customer.booking', ['id' => $booking->id]))->assertOk()
            ->assertSee(BookingChangeGate::CANCEL_CLOSED)->assertSee(BookingChangeGate::RESCHEDULE_LIMIT)
            ->assertDontSee('?do=cancel', false)->assertDontSee('?do=reschedule', false);

        Livewire::test(ManageBooking::class, ['id' => $booking->id])
            ->assertSee('This booking can no longer be changed')
            ->assertSee(BookingChangeGate::CANCEL_CLOSED)
            ->set('mode', 'cancel')->set('reason', 'Booked by mistake')->call('submit')
            ->assertHasErrors(['reason']);

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    /** @return array{0: User, 1: Seller} an approved second store and its owner */
    private function otherStore(): array
    {
        $owner = User::query()->create([
            'name' => 'Other Owner', 'email' => 'rules-other@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $store = Seller::query()->create([
            'user_id' => $owner->id, 'store_name' => 'Other Store',
            'slug' => 'rules-other-store', 'phone' => '9900110044', 'address_line' => '2 Road', 'city' => 'Pune',
            'state' => 'Maharashtra', 'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85',
            'zone_radius_km' => '5.00', 'delivery_type' => 'seller',
        ]);
        $admin = User::query()->create([
            'name' => 'Rules Admin', 'email' => 'rules-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
        $this->giveVerifiedKyc($store);
        app(ApproveSellerAction::class)->handle($store, $admin);
        $store->refresh()->forceFill(['is_published' => true])->save();

        return [$owner->refresh(), $store];
    }
}
