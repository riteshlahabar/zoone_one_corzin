<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Engagement\SubmitBookingReviewAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Booking\Concerns\RecordsMoney;
use Tests\Smoke\Booking\Concerns\SetsBookingRules;
use Tests\TestCase;

/** reviews.booking_id: nullable, unique, RESTRICT — and gone again on down(), reviews kept. */
final class AddBookingToReviewsMigrationSmokeTest extends TestCase
{
    use BuildsAServiceProvider, RecordsMoney, RefreshDatabase, SetsBookingRules;

    public function test_up_adds_the_approved_column_and_down_keeps_every_review(): void
    {
        // Shop reviews (500001) later moved the unique index on to booking + item: step back to this migration's own shape.
        $shopReviews = require database_path('migrations/2026_12_21_500001_add_shop_reviews_to_reviews.php');
        $shopReviews->down();
        $this->assertTheColumn();

        $this->buildServiceProvider('review-migration');
        $booking = $this->completedBooking();
        $shopReviews->up();
        app(SubmitBookingReviewAction::class)->handle($this->customer, (int) $booking->id, 5, 'Kept through a rollback.');
        $shopReviews->down();
        $migration = require database_path('migrations/2026_12_18_100010_add_booking_to_reviews.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('reviews', 'booking_id'));
        $this->assertSame('Kept through a rollback.', DB::table('reviews')->sole()->body);
        $this->assertTrue(Schema::hasIndex('reviews', 'reviews_customer_order_item_unique'));

        $migration->up();
        $this->assertTheColumn();
        $this->assertSame(1, DB::table('reviews')->count());

        $shopReviews->up();
        $this->assertTrue(Schema::hasIndex('reviews', 'reviews_store_key_unique'));
        $this->assertTrue(Schema::hasIndex('reviews', 'reviews_booking_item_unique'));
        $this->assertFalse(Schema::hasIndex('reviews', 'reviews_booking_unique'));
    }

    private function assertTheColumn(): void
    {
        $column = collect(Schema::getColumns('reviews'))->firstWhere('name', 'booking_id');
        $this->assertTrue($column['nullable']);
        $this->assertTrue(Schema::hasIndex('reviews', ['booking_id'], 'unique'));

        $key = collect(Schema::getForeignKeys('reviews'))->firstWhere('columns', ['booking_id']);
        $this->assertSame('bookings', $key['foreign_table']);
        $this->assertSame('restrict', $key['on_delete']);
    }
}
