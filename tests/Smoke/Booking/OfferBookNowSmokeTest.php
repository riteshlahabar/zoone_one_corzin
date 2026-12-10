<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Customer\Offer\Livewire\OfferDetails;
use Modules\Customer\Shell\PendingCoupon;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesCoupons;
use Tests\TestCase;

/**
 * Book now on `/offers/{id}`: a services coupon lists the provider's bookable
 * services, and choosing one saves the code for that store's booking review
 * and opens the service with the code in the URL. A service of another
 * store, or a products-only coupon, is refused.
 */
final class OfferBookNowSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesCoupons;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('offer-book');
    }

    public function test_book_now_saves_the_code_and_opens_the_service(): void
    {
        $coupon = $this->makeCoupon(['code' => 'CLEAN20', 'title' => 'Cleaning deal', 'applies_to' => 'services']);

        $this->get(route('customer.offer', $coupon->id))->assertOk()
            ->assertSeeText('Book now')
            ->assertSeeText($this->service->name)
            ->assertDontSeeText('Shop now');

        Livewire::test(OfferDetails::class, ['id' => $coupon->id])
            ->call('bookService', $this->service->id)
            ->assertRedirect(route('customer.services.show', ['id' => $this->service->id, 'coupon' => 'CLEAN20']));

        $this->assertSame('CLEAN20', app(PendingCoupon::class)->take((int) $this->store->id));
    }

    public function test_book_now_refuses_foreign_services_and_product_coupons(): void
    {
        $services = $this->makeCoupon(['code' => 'CLEAN20', 'applies_to' => 'services']);
        $goods = $this->makeCoupon(['code' => 'GOODS20', 'applies_to' => 'products']);

        Livewire::test(OfferDetails::class, ['id' => $services->id])
            ->call('bookService', 999999)
            ->assertNotFound();

        Livewire::test(OfferDetails::class, ['id' => $goods->id])
            ->call('bookService', $this->service->id)
            ->assertNotFound();

        $this->assertNull(app(PendingCoupon::class)->take((int) $this->store->id));
    }
}
