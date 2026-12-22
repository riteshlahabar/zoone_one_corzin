<?php

declare(strict_types=1);

namespace Tests\Smoke\TableBooking;

use App\Actions\Engagement\RatePurchaseAction;
use App\Actions\TableBooking\AcceptTableBookingAction;
use App\Actions\TableBooking\RecordTableVisitAction;
use App\Enums\ReviewSource;
use App\Enums\TableBookingStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * reviews.table_booking_id and review_prompts.table_booking_id: nullable,
 * unique, keyed — and gone again on down(), the reviews kept.
 */
final class AddTableBookingsToReviewsMigrationSmokeTest extends TestCase
{
    use RefreshDatabase, SetsUpARestaurant;

    public function test_up_adds_the_links_and_down_keeps_every_review(): void
    {
        $this->setUpRestaurant();
        $this->assertTheColumns();
        $booking = app(AcceptTableBookingAction::class)->handle($this->book('2026-12-21 12:00'));
        $this->travelTo($this->at('2026-12-21 13:00'));
        app(RecordTableVisitAction::class)->handle($booking, TableBookingStatus::Arrived);
        app(RecordTableVisitAction::class)->handle($booking->refresh(), TableBookingStatus::Completed);
        app(RatePurchaseAction::class)->handle($this->diner, ReviewSource::TableBooking, $booking->id, [
            'store' => ['rating' => 5, 'body' => 'Kept through a rollback.'],
        ]);
        $migration = require database_path('migrations/2026_12_22_800001_add_table_bookings_to_reviews.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('reviews', 'table_booking_id'));
        $this->assertFalse(Schema::hasColumn('review_prompts', 'table_booking_id'));
        $this->assertSame('Kept through a rollback.', DB::table('reviews')->sole()->body);
        $this->assertSame(0, DB::table('review_prompts')->count());

        $migration->up();
        $this->assertTheColumns();
        $this->assertSame(1, DB::table('reviews')->count());
    }

    private function assertTheColumns(): void
    {
        foreach (['reviews' => 'restrict', 'review_prompts' => 'cascade'] as $table => $onDelete) {
            $column = collect(Schema::getColumns($table))->firstWhere('name', 'table_booking_id');
            $this->assertTrue($column['nullable'], $table);
            $this->assertTrue(Schema::hasIndex($table, ['table_booking_id'], 'unique'), $table);

            $key = collect(Schema::getForeignKeys($table))->firstWhere('columns', ['table_booking_id']);
            $this->assertSame('table_bookings', $key['foreign_table'], $table);
            $this->assertSame($onDelete, $key['on_delete'], $table);
        }
    }
}
