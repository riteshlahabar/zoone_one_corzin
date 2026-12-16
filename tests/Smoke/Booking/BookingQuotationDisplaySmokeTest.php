<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Actions\Booking\DeclineBookingAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Booking\Livewire\BookingDetail as AdminBooking;
use Modules\Admin\Booking\Livewire\BookingList;
use Modules\Admin\Report\Livewire\BookingReport;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Seller\Booking\Livewire\BookingDetail as SellerBooking;
use Modules\Seller\Booking\Livewire\BookingQueue;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * A quotation booking has no price until the customer accepts one, and a
 * completed booking does not ask for a review nothing can take.
 *
 *   php artisan test --filter=BookingQuotationDisplaySmokeTest
 */
final class BookingQuotationDisplaySmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesAnAdmin;
    use PaysForBookingsOnline;
    use ReadsAnExport;
    use RefreshDatabase;
    use SetsBookingRules;

    private const PAGES = ['customer.booking', 'customer.booking.confirmation', 'customer.booking.tracking', 'customer.booking.manage'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('quotation-words');
        $this->service->forceFill(['price_type' => 'quotation', 'price_paise' => 0, 'visit_fee_paise' => 0])->save();
        $this->basic->forceFill(['price_paise' => 0])->save();
    }

    public function test_every_screen_says_price_on_quotation_until_a_price_is_agreed(): void
    {
        $booking = $this->quotationBooking();
        $zero = Money::fromPaise(0)->format();

        $this->actingAs($this->customer);
        foreach (self::PAGES as $page) {
            $this->get(route($page, ['id' => $booking->id]))->assertOk()->assertSee('Price on quotation')->assertDontSee($zero);
        }
        $this->get(route('customer.bookings'))->assertOk()->assertSee('Price on quotation')->assertDontSee($zero);

        $this->actingAs($this->owner);
        Livewire::test(BookingQueue::class)->assertSee('Price on quotation')->assertDontSee($zero)->call('sortBy', 'total_label')->assertOk();
        Livewire::test(SellerBooking::class, ['id' => $booking->id])->assertSee('Price on quotation');

        $this->actingAs($this->anAdmin());
        Livewire::test(BookingList::class)->assertSee('Price on quotation')->call('sortBy', 'total_label')->assertOk();
        Livewire::test(BookingReport::class)->assertSee('Price on quotation');
        Livewire::test(AdminBooking::class, ['id' => $booking->id])->assertSee('Price on quotation');
    }

    /** Zero would read as "no commission"; it is simply not known yet. */
    public function test_admin_sees_no_commission_figure_until_a_price_is_agreed(): void
    {
        $zero = Money::fromPaise(0)->format();
        $booking = $this->quoted();
        $this->actingAs($this->anAdmin());

        Livewire::test(BookingList::class)->assertSee($booking->reference)->assertDontSee($zero)
            ->call('sortBy', 'shown_commission_paise')->assertOk();
        Livewire::test(BookingReport::class)->assertSee($booking->reference);
        Livewire::test(AdminBooking::class, ['id' => $booking->id])->assertSeeInOrder(['Commission', '—', 'Provider earns', '—']);
        $this->assertStringNotContainsString($zero, $this->csvFrom(Livewire::test(BookingList::class)->call('export', 'csv')));

        $row = app(BookingRepositoryContract::class)->reportQuery()->sole();
        $this->assertNull($row->shown_commission_paise);
        $this->assertNull($row->shown_payout_paise);

        $agreed = app(AnswerBookingProposalAction::class)->accept($booking);
        $this->assertGreaterThan(0, (int) $agreed->commission_paise);
        Livewire::test(BookingList::class)->assertSee(Money::fromPaise((int) $agreed->commission_paise)->format());
        $this->assertSame((int) $agreed->commission_paise, app(BookingRepositoryContract::class)->reportQuery()->sole()->shown_commission_paise);
    }

    public function test_the_agreed_price_replaces_it(): void
    {
        $booking = $this->quoted();
        $this->assertSame('Price on quotation', $booking->total_label);

        $booking = app(AnswerBookingProposalAction::class)->accept($booking);
        $this->assertSame(Money::fromPaise(180000)->format(), $booking->total_label);

        $this->actingAs($this->customer)->get(route('customer.booking', ['id' => $booking->id]))
            ->assertSee(Money::fromPaise(180000)->format())->assertDontSee('Price on quotation');
    }

    public function test_the_quotation_note_is_not_called_a_reason(): void
    {
        $booking = $this->quoted();

        $this->actingAs($this->customer);
        foreach (['customer.booking', 'customer.booking.tracking'] as $page) {
            $this->get(route($page, ['id' => $booking->id]))->assertSee('Quotation note')->assertSee('Two painters, two days')
                ->assertDontSee('Reason:');
        }
        Livewire::actingAs($this->owner)->test(SellerBooking::class, ['id' => $booking->id])->assertSee('Quotation note');
        Livewire::actingAs($this->anAdmin())->test(AdminBooking::class, ['id' => $booking->id])->assertSee('Quotation note');

        // A refusal still has a reason.
        $declined = app(DeclineBookingAction::class)->handle($this->quotationBooking('13:00'), 'Too far');
        $this->actingAs($this->customer)->get(route('customer.booking', ['id' => $declined->id]))
            ->assertSee('Reason:')->assertDontSee('Quotation note');
    }

    public function test_the_checkout_does_not_ask_for_zero_rupees(): void
    {
        $this->actingAs($this->customer);
        app(BookingDraft::class)->merge((int) $this->service->id, [
            'package_id' => (int) $this->basic->id, 'starts_at' => $this->tomorrowAt('09:00')->toIso8601String(),
            'address_id' => (int) $this->home->id, 'location' => 'at_customer',
        ]);

        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])
            ->assertSee('Price on quotation')->assertDontSee(Money::fromPaise(0)->format());
    }

    /** Reviews belong to delivered orders; no screen takes one for a booking. */
    public function test_a_completed_booking_does_not_invite_a_review(): void
    {
        $this->assertStringNotContainsString('experience', BookingStatus::Completed->hint());
        $this->get(route('customer.services.show', ['id' => $this->service->id, 'tab' => 'reviews']))
            ->assertOk()->assertDontSee('book and review');
    }

    private function quotationBooking(string $time = '09:00'): Booking
    {
        $booking = $this->unpaidOnlineBooking($time);
        // A quotation is never paid in advance; put it where the checkout puts it.
        $booking->forceFill(['status' => BookingStatus::AwaitingProvider->value, 'payment_method' => Booking::PAY_AFTER_SERVICE])->save();

        return $booking->refresh();
    }

    private function quoted(): Booking
    {
        return app(ProposeBookingChangeAction::class)
            ->handle($this->quotationBooking(), null, Money::fromRupees('1800'), 'Two painters, two days');
    }
}
