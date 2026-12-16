<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/**
 * The service and booking pages sit in the shared page frame: one column on a
 * phone, the shell's side margins and the shell's breadcrumb gap.
 *
 *   php artisan test --filter=StorefrontLayoutSmokeTest
 */
final class StorefrontLayoutSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use RefreshDatabase;
    use SetsBookingRules;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildServiceProvider('layout');
        $this->booking = $this->confirmedBooking();
    }

    public function test_the_service_page_stacks_its_columns_after_every_desktop_rule(): void
    {
        $html = (string) $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertOk()->getContent();

        preg_match_all('/#serviceDetail \.detail-layout\{[^}]*grid-template-columns:([^;}]+)/', $html, $rules);

        $this->assertCount(2, $rules[1], 'One desktop rule and one stacked rule.');
        $this->assertSame('minmax(0,1fr)', end($rules[1]), 'A later desktop rule would undo the stacking.');
    }

    public function test_the_booking_pages_use_the_shared_margins_and_breadcrumb(): void
    {
        $this->actingAs($this->customer);
        $booking = ['id' => $this->booking->id];

        foreach ([
            'bookingDetail' => route('customer.booking', $booking),
            'bookingConfirmation' => route('customer.booking.confirmation', $booking),
            'bookingTracking' => route('customer.booking.tracking', $booking),
            'manageBooking' => route('customer.booking.manage', $booking),
            'bookingForm' => route('customer.book', ['id' => $this->service->id]),
            'providerSelection' => route('customer.services.category', ['category' => 'home-cleaning']),
        ] as $page => $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="'.$page.'" class="wrap"', false)
                ->assertSee('<div class="breadcrumb">', false)
                ->assertDontSee('#'.$page.'{max-width', false);
        }
    }
}
