<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Engagement\SubmitBookingReviewAction;
use App\Enums\OrderStatus;
use App\Enums\ReviewHideReason;
use App\Enums\ReviewStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Review\Livewire\ReviewList as AdminReviewList;
use Modules\Admin\Review\Livewire\ReviewModeration;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Seller\Review\Livewire\ReviewList as SellerReviewList;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\Smoke\Concerns\BuildsARivalStore;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\Smoke\Concerns\ReadsAnExport;
use Tests\TestCase;

/**
 * The admin's and the store's review lists name the booking a review is about.
 *
 *   php artisan test --filter=BookingReviewPanelSmokeTest
 */
final class BookingReviewPanelSmokeTest extends TestCase
{
    use BuildsARivalStore, BuildsAServiceProvider, MakesAnAdmin, ReadsAnExport, RecordsMoney, RefreshDatabase, SetsBookingRules;

    private Booking $booking;

    private Review $bookingReview;

    private Review $orderReview;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('booking-review-panel');
        $this->booking = $this->completedBooking();
        $this->bookingReview = app(SubmitBookingReviewAction::class)
            ->handle($this->customer, (int) $this->booking->id, 5, 'Words about the booking.');

        $this->orderReview = new Review(['rating' => 4, 'body' => 'Words about the order.']);
        $this->orderReview->forceFill([
            'customer_id' => $this->customer->id, 'seller_id' => $this->store->id, 'item_id' => $this->service->id,
            'order_id' => $this->orderWithStatus(OrderStatus::Delivered)->id, 'status' => ReviewStatus::Published,
        ])->save();
    }

    public function test_the_admin_list_names_filters_searches_and_exports_the_booking(): void
    {
        $list = Livewire::actingAs($this->anAdmin())->test(AdminReviewList::class)
            ->set('filters.status', ReviewStatus::Published->value)
            ->assertSee($this->booking->reference)->assertSee($this->orderReview->order->order_number);

        $list->set('filters.subject', 'booking')->assertSee('Words about the booking.')->assertDontSee('Words about the order.');
        $csv = $this->csvFrom($list->call('export', 'csv'));
        $this->assertStringContainsString($this->booking->reference, $csv);
        $this->assertStringNotContainsString('Words about the order.', $csv);

        $list->set('filters.subject', 'order')->assertSee('Words about the order.')->assertDontSee('Words about the booking.');
        $list->set('filters.subject', 'nonsense')->assertSee('Words about the order.')->assertSee('Words about the booking.');
        $list->set('filters.subject', '')->set('search', $this->booking->reference)
            ->assertSee('Words about the booking.')->assertDontSee('Words about the order.');
    }

    public function test_the_admin_opens_the_booking_and_hides_the_review(): void
    {
        Livewire::actingAs($this->anAdmin())->test(ReviewModeration::class, ['id' => $this->bookingReview->id])
            ->assertSee($this->booking->reference)
            ->assertSee(route('admin.booking.show', ['id' => $this->booking->id]), false)
            ->call('askHide')->set('reason', ReviewHideReason::Abusive->value)->call('hide')->assertHasNoErrors();

        $this->assertSame(ReviewStatus::Hidden, $this->bookingReview->fresh()->status);
        $this->assertSame('4.0 (1 review)', app(ReviewRepositoryContract::class)->ratingForSeller((int) $this->store->id)->label());
        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])->set('tab', 'reviews')
            ->assertDontSee('Words about the booking.');
        Livewire::actingAs($this->owner)->test(SellerReviewList::class)->assertDontSee('Words about the booking.');
    }

    public function test_the_store_sees_its_published_reviews_with_filters_and_export(): void
    {
        $this->actingAs($this->owner)->get(route('seller.review.index'))->assertOk()
            ->assertSee('Customer reviews')->assertSee($this->booking->reference);

        $list = Livewire::actingAs($this->owner)->test(SellerReviewList::class)
            ->assertSee('Words about the order.')
            ->set('filters.subject', 'booking')
            ->assertSee('Words about the booking.')->assertDontSee('Words about the order.');

        $csv = $this->csvFrom($list->call('export', 'csv'));
        $this->assertStringContainsString($this->booking->reference, $csv);
        $this->assertStringNotContainsString('Words about the order.', $csv);

        $list->call('rowAction', 'view', (int) $this->bookingReview->id)
            ->assertRedirect(route('seller.booking.show', ['id' => $this->booking->id]));

        $list->set('filters.subject', '')->set('filters.rating', '4')
            ->assertSee('Words about the order.')->assertDontSee('Words about the booking.');
    }

    public function test_a_review_waiting_for_a_check_is_not_shown_to_the_store(): void
    {
        $this->bookingReview->forceFill(['status' => ReviewStatus::Pending])->save();

        Livewire::actingAs($this->owner)->test(SellerReviewList::class)->assertDontSee('Words about the booking.');
    }

    public function test_another_stores_reviews_are_neither_listed_nor_opened(): void
    {
        $this->bookingReview->forceFill(['seller_id' => $this->rivalStore()->id])->save();

        Livewire::actingAs($this->owner)->test(SellerReviewList::class)
            ->assertDontSee('Words about the booking.')
            ->call('rowAction', 'view', (int) $this->bookingReview->id)->assertNoRedirect();
    }
}
