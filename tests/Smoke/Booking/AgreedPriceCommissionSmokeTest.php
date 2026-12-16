<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AnswerBookingProposalAction;
use App\Actions\Booking\ProposeBookingChangeAction;
use App\Actions\Payout\BuildSettlementAction;
use App\Actions\Payout\Data\SettlementPeriod;
use App\Enums\BookingStatus;
use App\Enums\BusinessType;
use App\Enums\PaymentStatus;
use App\Enums\RevenueModel;
use App\Enums\UserRole;
use App\Models\CommissionSlab;
use App\Models\GstRate;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Report\Livewire\BookingReport;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Seller\Payout\MonthlyEarnings;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Booking\Concerns\AgreesAPrice;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Point 78: commission is charged on the confirmed final service amount. When
 * the customer accepts a quotation or a revised price, commission and payout
 * follow the new price at the rate the booking was placed at.
 *
 *   php artisan test --filter=AgreedPriceCommissionSmokeTest
 */
final class AgreedPriceCommissionSmokeTest extends TestCase
{
    use AgreesAPrice;
    use BuildsAServiceProvider;
    use MakesCoupons;
    use PaysForBookingsOnline;
    use RecordsMoney;
    use RefreshDatabase;
    use SetsBookingRules;

    private CommissionSlab $slab;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(IstDate::today()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->buildServiceProvider('agreed-price');
        $this->slab = $this->serviceSlab();
    }

    /** @return array<string, array{0: bool, 1: ?string, 2: bool}> quotation, new time, paid online */
    public static function agreements(): array
    {
        return [
            'quotation, paid after service' => [true, null, false],
            'revised price, paid after service' => [false, null, false],
            'revised price, paid online' => [false, null, true],
            'new time and price, paid after service' => [false, '13:00', false],
            'new time and price, paid online' => [false, '13:00', true],
        ];
    }

    #[DataProvider('agreements')]
    public function test_the_agreed_price_is_what_every_figure_is_taken_from(bool $quotation, ?string $time, bool $online): void
    {
        $booking = $quotation ? $this->requestQuotation() : $this->bookAt(49900, $online);
        $booking = $this->complete($this->agree($booking, 200000, $time));

        // ₹2,000 at 15% = ₹300; the ₹50 visit fee carries no commission.
        $this->assertSame([205000, 30000, 175000], $this->money3($booking));

        $entry = SellerLedgerEntry::query()->where('booking_id', $booking->id)->sole();
        $this->assertSame($online ? ['credit', 175000] : ['debit', 30000], [$entry->direction->value, (int) $entry->amount_paise]);

        $finance = app(DashboardRepositoryContract::class)->financeStats(IstDate::today()->startOfMonth(), IstDate::today()->endOfMonth());
        $this->assertSame([205000, 30000], [$finance['gross']->toPaise(), $finance['commission']->toPaise()]);

        $month = app(MonthlyEarnings::class)->month((int) $this->store->id);
        $this->assertSame([205000, 30000, 175000], [$month->sales()->toPaise(), $month->commission->toPaise(), $month->net->toPaise()]);

        $this->actingAs(User::query()->create([
            'name' => 'Agreed Admin', 'email' => 'agreed-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]));
        $row = Livewire::test(BookingReport::class)->viewData('rows')->sole();
        $this->assertSame([30000, 175000], [$row->shown_commission_paise, $row->shown_payout_paise]);
        $row = Livewire::test(CommissionReport::class)->viewData('rows')->sole();
        $this->assertSame([205000, 30000, 175000], [(int) $row->grand_total_paise, (int) $row->commission_paise, (int) $row->seller_payout_paise]);

        $this->travel(30)->days();
        $payout = app(BuildSettlementAction::class)->handle($this->store, SettlementPeriod::between('2026-12-01', '2026-12-31'));
        $this->assertSame([205000, 30000, 175000], [(int) $payout->gross_paise, (int) $payout->commission_paise, (int) $payout->net_paise]);
    }

    public function test_the_rate_is_the_one_the_booking_was_placed_at(): void
    {
        $booking = $this->requestQuotation();
        $this->slab->update(['rate_bps' => 3000]);

        $agreed = $this->agree($booking, 200000);

        $this->assertSame([1500, 30000], [(int) $agreed->commission_rate_bps, (int) $agreed->commission_paise]);
    }

    public function test_a_store_override_and_its_flat_fee_apply_to_the_agreed_price(): void
    {
        CommissionSlab::query()->create([
            'name' => 'Own', 'seller_id' => $this->store->id, 'rate_bps' => 500, 'flat_fee_paise' => 1000,
            'effective_from' => IstDate::today(), 'is_active' => true,
        ]);

        $this->assertSame([205000, 11000, 194000], $this->money3($this->agree($this->requestQuotation(), 200000)));
    }

    public function test_a_category_rate_applies_to_the_agreed_price(): void
    {
        CommissionSlab::query()->create([
            'name' => 'Cleaning', 'category_id' => $this->marketplaceCategory->id, 'business_type' => BusinessType::Service->value,
            'rate_bps' => 700, 'effective_from' => IstDate::today(), 'is_active' => true,
        ]);

        $this->assertSame([205000, 14000, 191000], $this->money3($this->agree($this->requestQuotation(), 200000)));
    }

    public function test_a_subscription_only_store_pays_no_commission_but_is_paid_the_agreed_price(): void
    {
        $this->store->forceFill(['revenue_model' => RevenueModel::SubscriptionOnly->value])->save();

        $this->assertSame([205000, 0, 205000], $this->money3($this->agree($this->requestQuotation(), 200000)));
    }

    /** Requirement 8.2, as for orders: prices include GST, commission is not charged on it. */
    public function test_gst_is_left_out_of_the_commission_when_booked_and_when_agreed(): void
    {
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $this->serviceCategory->forceFill(['default_gst_rate_id' => GstRate::query()->where('rate_bps', 1800)->value('id')])->save();

        // ₹1,180 holds ₹1,000 + 18% GST: 15% of ₹1,000.
        $booking = $this->bookAt(118000);
        $this->assertSame([123000, 15000, 108000], $this->money3($booking));

        // ₹2,360 holds ₹2,000 + GST.
        $this->assertSame([241000, 30000, 211000], $this->money3($this->agree($booking, 236000)));
    }

    public function test_the_coupon_is_taken_off_before_commission(): void
    {
        $this->makeCoupon(['code' => 'CLEAN20', 'percent_off' => 20, 'max_discount_rupees' => '200']);
        $booking = $this->bookAt(150000, coupon: 'CLEAN20');
        $this->assertSame([135000, 19500, 115500], $this->money3($booking));

        // The ₹200 off stays: commission on ₹1,000 − ₹200.
        $booking = $this->agree($booking, 100000);
        $this->assertSame([85000, 12000, 73000], $this->money3($booking));
    }

    public function test_a_coupon_larger_than_the_agreed_price_leaves_no_commission(): void
    {
        $this->makeCoupon(['code' => 'CLEAN20', 'percent_off' => 20, 'max_discount_rupees' => '200']);

        $this->assertSame([0, 0, 0], $this->money3($this->agree($this->bookAt(150000, coupon: 'CLEAN20'), 10000)));
    }

    public function test_a_new_time_alone_changes_no_money(): void
    {
        $booking = $this->bookAt(49900);
        $before = $this->money3($booking);
        $this->slab->update(['rate_bps' => 3000]);

        $this->assertSame($before, $this->money3($this->agree($booking, null, '13:00')));
    }

    public function test_a_proposal_replaced_or_declined_changes_no_money(): void
    {
        $booking = $this->bookAt(49900, online: true);
        $before = $this->money3($booking);
        $propose = app(ProposeBookingChangeAction::class);

        $propose->handle($booking, null, Money::fromPaise(200000), null);
        // The provider withdraws the price by proposing only a time.
        $booking = $propose->handle($booking->refresh(), $this->tomorrowAt('13:00'), null, null);
        $this->assertNull($booking->proposed_price_paise);
        $this->assertSame($before, $this->money3($booking));

        $booking = app(AnswerBookingProposalAction::class)->decline($booking);
        $this->assertSame([BookingStatus::Cancelled, $before], [$booking->status, $this->money3($booking)]);
        // Paid online: the whole payment goes back.
        $payment = Payment::query()->where('booking_id', $booking->id)->sole();
        $this->assertSame([PaymentStatus::Refunded, 54900], [$payment->status, (int) $payment->amount_paise]);
        $this->assertSame(0, SellerLedgerEntry::query()->where('booking_id', $booking->id)->count());
    }
}
