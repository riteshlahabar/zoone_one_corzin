<?php

declare(strict_types=1);

namespace Tests\Smoke\Lodging;

use App\Actions\Lodging\AcceptLodgingBookingAction;
use App\Enums\LodgingBookingStatus;
use App\Models\LodgingBooking;
use App\Support\ItemPhotoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Smoke\Lodging\Concerns\BuildsALodge;
use Tests\TestCase;

/**
 * After booking, the customer and the lodge see the photo of each booked room.
 *
 *   php artisan test --filter=BookedRoomPhotosSmokeTest
 */
final class BookedRoomPhotosSmokeTest extends TestCase
{
    use BuildsALodge, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildLodge();
    }

    private function customerPage(LodgingBooking $booking): string
    {
        return (string) $this->actingAs($this->customer)->get(route('customer.lodging.show', ['id' => $booking->id]))->assertOk()->getContent();
    }

    private function lodgePage(LodgingBooking $booking): string
    {
        return (string) $this->actingAs($this->lodgeOwner)->get(route('seller.lodging.show', ['id' => $booking->id]))->assertOk()->getContent();
    }

    /** Paid, so the lodge sees it. */
    private function requested(LodgingBooking $booking): LodgingBooking
    {
        $booking->forceFill(['status' => LodgingBookingStatus::Requested->value])->save();

        return $booking;
    }

    /** @param  list<?string>  $photos  the photo of each room, in order */
    private function assertRoomPhotos(array $photos, string $page, string $holder): void
    {
        $this->assertSame(1, preg_match('/<(ul|div)[^>]*'.$holder.'.*?<\/(?:ul|td)>/s', $page, $block), $holder);
        preg_match_all('/<img src="([^"]+)"/', $block[0], $shown);
        $this->assertSame(array_map(fn (?string $path): string => ItemPhotoUrl::small($path) ?? asset('assets/customer/placeholder.svg'), $photos), $shown[1]);
    }

    public function test_the_customer_and_the_lodge_see_each_booked_room(): void
    {
        $own = $this->givePhoto('102');
        $booking = $this->requested($this->book(['102', '103']));
        $photos = [$own, $this->standard->photos[0]]; // 103 has none: its type's.

        $page = $this->customerPage($booking);
        $this->assertStringContainsString('2 (Room 102, Room 103)', $page, 'The customer picked them, so they are named before the lodge accepts.');
        $this->assertRoomPhotos($photos, $page, 'data-given-rooms');
        $this->assertRoomPhotos($photos, $this->lodgePage($booking), 'data-room-photos');

        app(AcceptLodgingBookingAction::class)->handle((int) $this->lodge->id, (int) $booking->id);
        $this->assertRoomPhotos($photos, $this->customerPage($booking), 'data-given-rooms');
        $this->actingAs($this->customer)->get(route('customer.bookings'))->assertOk()->assertSee($booking->reference);
    }

    /** One made before rooms had photos, and one whose room the seller has removed since: the type's photos, the room's name. */
    public function test_an_older_booking_and_a_removed_room_show_the_types_photos(): void
    {
        $own = $this->givePhoto('101');
        $booking = $this->requested($this->book(['101']));
        DB::table('lodging_booking_rooms')->update(['lodging_room_id' => null]);

        foreach ([[$this->customerPage($booking), 'data-given-rooms'], [$this->lodgePage($booking), 'data-room-photos']] as [$page, $holder]) {
            $this->assertStringContainsString('Room 101', $page);
            $this->assertRoomPhotos($this->standard->photos, $page, $holder);
        }

        // Its type has no photo either: another room of the type stands in. Then none has one (an imported type).
        $this->standard->update(['photos' => []]);
        $this->assertRoomPhotos([$own], $this->customerPage($booking), 'data-given-rooms');
        DB::table('lodging_rooms')->update(['photos' => null]);
        $this->assertRoomPhotos([null], $this->customerPage($booking), 'data-given-rooms');
        $this->assertStringContainsString('Room 101', $this->lodgePage($booking));
    }

    public function test_more_booked_rooms_cost_no_more_queries(): void
    {
        $one = $this->requested($this->book(['101']));
        $two = $this->requested($this->book(['102', '103']));
        $count = function (LodgingBooking $booking): array {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->customerPage($booking);
            $customer = count(DB::getQueryLog());
            $this->lodgePage($booking);
            DB::disableQueryLog();

            return [$customer, count(DB::getQueryLog()) - $customer];
        };
        $count($one);

        $this->assertSame($count($one), $count($two));
    }

    public function test_the_migration_goes_back_and_forth(): void
    {
        $migration = require database_path('migrations/2026_12_28_300001_add_photos_to_lodging_rooms_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('lodging_rooms', 'photos'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('lodging_rooms', 'photos'));
        $this->assertNull($this->room('101')->photos);
        $this->assertSame(4, DB::table('lodging_rooms')->count());
    }
}
