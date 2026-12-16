<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\AdminCancelBookingAction;
use App\Actions\Booking\ConfirmBookingAction;
use App\Actions\Booking\ProviderCancelBookingAction;
use App\Models\Booking;
use App\Models\BusinessSetting;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingTracking as CustomerBooking;
use Modules\Seller\Booking\Livewire\BookingDetail as SellerBooking;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\PaysForBookingsOnline;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * "Booking activity" names who really did each thing, to both parties.
 *
 *   php artisan test tests/Smoke/Booking/BookingActivityWordingSmokeTest.php
 */
final class BookingActivityWordingSmokeTest extends TestCase
{
    use BuildsAServiceProvider, PaysForBookingsOnline, RefreshDatabase, SetsBookingRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('booking-activity');
    }

    public function test_the_payment_is_the_customers(): void
    {
        $booking = app(ConfirmBookingAction::class)->handle($this->paidOnlineBooking());

        $this->assertActivity($booking, seller: ['Payment received · customer', 'Provider confirmed · you'],
            customer: ['Payment received By you', 'Provider confirmed By the provider']);
    }

    public function test_a_cancellation_names_the_marketplace_or_the_provider(): void
    {
        BusinessSetting::query()->create(['business_name' => 'Test Bazaar']);
        app(BusinessSettingRepositoryContract::class)->forget();

        $booking = app(AdminCancelBookingAction::class)->handle($this->paidOnlineBooking(), 'Duplicate');
        $this->assertActivity($booking, seller: ['Cancelled by Test Bazaar · Test Bazaar'], customer: ['Cancelled by Test Bazaar By Test Bazaar · Duplicate']);

        $booking = app(ProviderCancelBookingAction::class)->handle($this->confirmedBooking('13:00'), (int) $this->store->id, 'Unwell');
        $this->assertActivity($booking, seller: ['Cancelled by provider · you'], customer: ['Cancelled by provider By the provider · Unwell']);
    }

    /**
     * @param  list<string>  $seller
     * @param  list<string>  $customer
     */
    private function assertActivity(Booking $booking, array $seller, array $customer): void
    {
        foreach ([[$this->owner, SellerBooking::class, $seller], [$this->customer, CustomerBooking::class, $customer]] as [$user, $screen, $texts]) {
            $html = Livewire::actingAs($user)->test($screen, ['id' => $booking->id])->html();
            $page = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html))));

            foreach ($texts as $text) {
                $this->assertStringContainsString($text, (string) $page);
            }
        }
    }
}
