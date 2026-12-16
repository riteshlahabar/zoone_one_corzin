<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Booking\BookingCommission;
use App\Booking\BookingMoneyAudit;
use App\Models\Booking;
use App\Models\GstRate;
use App\Models\SellerLedgerEntry;
use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Smoke\Booking\Concerns\AgreesAPrice;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * The read-only list of bookings whose stored money does not match their
 * price, and what happens to an online payment when the price changes.
 *
 *   php artisan test --filter=BookingMoneyAuditSmokeTest
 */
final class BookingMoneyAuditSmokeTest extends TestCase
{
    use AgreesAPrice;
    use BuildsAServiceProvider;
    use PaysForBookingsOnline;
    use RecordsMoney;
    use RefreshDatabase;
    use SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(IstDate::today()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->buildServiceProvider('money-audit');
        $this->serviceSlab();
    }

    public function test_right_bookings_are_not_listed(): void
    {
        $this->confirmAndComplete($this->bookAt(49900));
        $this->complete($this->agree($this->bookAt(49900, time: '13:00'), 200000));

        $this->artisan('bookings:check-money')->expectsOutputToContain('has the right figures')->assertSuccessful();
    }

    public function test_a_quoted_booking_completed_before_the_fix_is_listed_and_not_changed(): void
    {
        $booking = $this->agree($this->requestQuotation(), 200000);
        // As the old code left it: the figures of the ₹0 request.
        $booking->forceFill(['commission_paise' => 0, 'seller_payout_paise' => 5000])->save();
        $booking = $this->complete($booking);
        $before = [Booking::query()->toBase()->get()->toJson(), SellerLedgerEntry::query()->toBase()->get()->toJson()];

        $finding = app(BookingMoneyAudit::class)->findings()->sole();
        $this->assertSame([30000, 175000], [$finding['expected']['commission_paise'], $finding['expected']['seller_payout_paise']]);
        $this->assertSame([BookingMoneyAudit::UNBALANCED], $finding['reasons']);

        DB::enableQueryLog();
        $this->assertSame(0, Artisan::call('bookings:check-money'));
        $this->assertSame([], array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $q): bool => ! str_starts_with(strtolower($q), 'select')));

        $output = Artisan::output();
        foreach ([$booking->reference, '₹0.00', '₹300.00', '₹50.00', '₹1,750.00', 'nothing was changed'] as $text) {
            $this->assertStringContainsString($text, $output);
        }
        $this->assertSame($before, [Booking::query()->toBase()->get()->toJson(), SellerLedgerEntry::query()->toBase()->get()->toJson()]);
    }

    public function test_commission_taken_on_gst_is_listed(): void
    {
        $this->store->account->forceFill(['gstin' => '27ABCDE1234F1Z5'])->save();
        $this->serviceCategory->forceFill(['default_gst_rate_id' => GstRate::query()->where('rate_bps', 1800)->value('id')])->save();
        $booking = $this->confirmAndComplete($this->bookAt(118000));
        $booking->forceFill(['commission_paise' => 17700, 'seller_payout_paise' => 105300])->save();

        $finding = app(BookingMoneyAudit::class)->findings()->sole();
        $this->assertSame([15000, [BookingMoneyAudit::COMMISSION]], [$finding['expected']['commission_paise'], $finding['reasons']]);
    }

    /** Agreed before a paid booking's price was fixed (16-12-2026): still listed, and not changed. */
    public function test_an_online_payment_that_differs_from_the_agreed_price_is_listed(): void
    {
        $booking = $this->bookAt(49900, online: true);
        $booking->forceFill(['price_paise' => 200000, ...app(BookingCommission::class)->forAgreedPrice($booking, 200000, 0)])->save();
        $booking = $this->confirmAndComplete($booking);

        $finding = app(BookingMoneyAudit::class)->findings()->sole();
        $this->assertSame([54900, 205000], [$finding['paid_online'], (int) $booking->total_paise]);
        $this->assertSame([BookingMoneyAudit::PAID_ONLINE], $finding['reasons']);
        $this->assertSame(175000, (int) $finding['wallet']->amount_paise);
    }
}
