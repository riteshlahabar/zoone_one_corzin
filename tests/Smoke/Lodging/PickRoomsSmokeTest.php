<?php

declare(strict_types=1);

namespace Tests\Smoke\Lodging;

use App\Actions\Lodging\SetRoomOpenAction;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;
use App\Models\LodgingRoom;
use App\Support\ItemPhotoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Lodging\Livewire\BookLodging;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Lodging\Concerns\BuildsALodge;
use Tests\TestCase;

/**
 * The customer picks the exact rooms, and gets those or none. Dates are the
 * page's own first ones: tomorrow night.
 *
 *   php artisan test --filter=PickRoomsSmokeTest
 */
final class PickRoomsSmokeTest extends TestCase
{
    use BuildsALodge, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildLodge();
    }

    private function page(int $rooms = 1, int $guests = 1): Testable
    {
        return Livewire::actingAs($this->customer)->test(BookLodging::class, ['id' => $this->lodge->id])
            ->set('guests', (string) $guests)->set('rooms', (string) $rooms)->call('search');
    }

    private function idOf(string $room): string
    {
        return (string) $this->room($room)->id;
    }

    /** @return list<string> */
    private function namesOf(LodgingBooking $booking): array
    {
        return $booking->rooms()->pluck('room_name')->all();
    }

    private function onlyBooking(): LodgingBooking
    {
        $this->assertSame(1, LodgingBooking::query()->count());

        return LodgingBooking::query()->firstOrFail();
    }

    public function test_every_available_room_is_listed_under_its_type_with_its_own_photos(): void
    {
        $own = $this->givePhoto('102');
        $this->book(['103']);
        app(SetRoomOpenAction::class)->handle((int) $this->lodge->id, (int) $this->room('Garden room')->id, false);

        $page = $this->page();
        $this->assertInOrder($page, ['Standard AC Room', '₹1,500.00', 'Room 101', 'Room 102']);
        $page->assertDontSee('Room 103')->assertDontSee('Garden room')->assertDontSee('Family Room')
            ->assertSeeHtml('src="'.ItemPhotoUrl::small($own).'" alt="Room 102, photo 1"')
            ->assertSeeHtml('src="'.ItemPhotoUrl::small($this->standard->photos[0]).'" alt="Room 101, photo 1"');
        $this->assertStringNotContainsString('rooms picked', $page->html());
    }

    /** @param  list<string>  $texts  as a person reads them, one after the other */
    private function assertInOrder(Testable $page, array $texts): void
    {
        $this->assertMatchesRegularExpression('/'.implode('.*', array_map(fn (string $text): string => preg_quote($text, '/'), $texts)).'/su', strip_tags($page->html()));
    }

    public function test_one_room_takes_one_press_and_exactly_that_room_is_booked(): void
    {
        $own = $this->givePhoto('102');
        $this->page()->call('choose', (string) $this->standard->id, $this->idOf('102'))->assertHasNoErrors()
            ->assertSee('Review and pay')->assertSee('Room 102')->assertDontSee('Room 101')
            ->assertSeeHtml('src="'.ItemPhotoUrl::small($own).'"')
            ->assertSee('1 room × 1 night × ₹1,500.00')
            ->call('pay')->assertHasNoErrors()->assertDispatched('zo-pay-open');

        $this->assertSame(['102'], $this->namesOf($this->onlyBooking()));
    }

    public function test_two_rooms_are_picked_one_by_one_and_the_page_waits_for_the_count(): void
    {
        $type = (string) $this->standard->id;
        $field = 'picked.'.$type;
        $page = $this->page(2)->assertSee('0 of 2 rooms picked')->assertSee('Pick 2 rooms of one room type');

        $page->call('choose', $type)->assertHasErrors([$field])->assertSee('Please pick 2 rooms to go on.')->assertSet('roomType', '')
            ->assertDispatched('crud-focus-invalid', field: $field);
        $page->call('pick', $this->idOf('103'))->assertHasNoErrors()->assertSee('1 of 2 rooms picked')
            ->call('choose', $type)->assertSee('Please pick 1 more room to go on.')->assertSee('1 of 2 rooms picked');
        $page->call('pick', $this->idOf('101'))->call('pick', $this->idOf('101'))->assertSee('2 of 2 rooms picked')
            ->call('pick', $this->idOf('102'))->assertHasErrors([$field])->assertSee('Take one off to pick another.')->assertSee('2 of 2 rooms picked')
            ->call('unpick', $this->idOf('103'))->assertHasNoErrors()->assertSee('1 of 2 rooms picked')
            ->call('pick', $this->idOf('102'))->assertSee('2 of 2 rooms picked');

        $page->call('choose', $type)->assertHasNoErrors();
        $this->assertInOrder($page, ['Review and pay', 'Room 101', 'Room 102', '2 rooms × 1 night × ₹1,500.00', '₹3,000.00']);
        $page->call('pay')->assertDispatched('zo-pay-open');

        $booking = $this->onlyBooking();
        $this->assertSame(['101', '102'], $this->namesOf($booking));
        $this->assertSame(300000, $booking->total_paise);
    }

    public function test_picking_a_room_of_another_type_starts_again_there(): void
    {
        $this->family->rooms()->create(['seller_id' => $this->lodge->id, 'name' => '301']);

        $page = $this->page(2)->call('pick', $this->idOf('101'))->call('pick', $this->idOf('301'))->assertSet('picked', $this->idOf('301'));
        $this->assertInOrder($page, ['0 of 2 rooms picked', '1 of 2 rooms picked']);
        $this->assertInOrder($page->call('pick', $this->idOf('Garden room')), ['0 of 2 rooms picked', '2 of 2 rooms picked']);
        // Book now of the type nothing is picked in.
        $page->call('choose', (string) $this->standard->id)->assertHasErrors('picked.'.$this->standard->id)
            ->assertSee('Please pick rooms under Standard AC Room.')->assertSet('roomType', '');
    }

    public function test_changing_the_stay_drops_the_picks_that_no_longer_fit(): void
    {
        [$first, $second, $third] = [$this->idOf('101'), $this->idOf('102'), $this->idOf('103')];
        $this->bookLater('102');
        $page = $this->page(3)->call('pick', $first)->call('pick', $second)->call('pick', $third)->assertSet('picked', "{$first},{$second},{$third}");

        // Fewer rooms: the last one picked goes. More guests than the type takes: all go.
        $page->set('rooms', '2')->call('search')->assertSet('picked', "{$first},{$second}")
            ->set('guests', '5')->call('search')->assertSet('picked', '');

        // 102 is taken on the new dates.
        $page->set('guests', '1')->call('search')->call('pick', $first)->call('pick', $second)
            ->set('checkOut', now()->addDays(4)->format('Y-m-d'))->call('search')->assertSet('picked', $first)
            ->set('rooms', '1')->call('search')->assertSet('picked', '');
    }

    /** 102 has a guest from the night after tomorrow. */
    private function bookLater(string $room): void
    {
        $this->row('lodging_walk_ins', ['lodging_room_id' => $this->idOf($room), 'check_in' => now()->addDays(2)->toDateString(), 'check_out' => now()->addDays(3)->toDateString()]);
    }

    public function test_a_room_taken_meanwhile_is_named_and_never_swapped(): void
    {
        $page = $this->page()->call('choose', (string) $this->standard->id, $this->idOf('102'))->assertSee('Review and pay');
        $this->book(['102'], by: $this->lodgeOwner);

        $page->call('pay')->assertHasErrors('roomType')->assertNotDispatched('zo-pay-open')
            ->assertSee('Room 102 is not available for these dates any more. Nothing was paid.')
            ->assertSet('roomType', '')->assertSet('picked', '')->assertSee('Room 101')
            ->assertDispatched('crud-focus-invalid', field: 'roomType');
        $this->assertSame(0, LodgingBooking::query()->where('customer_id', $this->customer->id)->count());

        // Two asked for, one gone: the other stays picked.
        $page->set('rooms', '2')->call('search')->call('pick', $this->idOf('101'))->call('pick', $this->idOf('103'));
        app(SetRoomOpenAction::class)->handle((int) $this->lodge->id, (int) $this->idOf('103'), false);
        DB::table('lodging_booking_rooms')->delete(); // 102 is free again, so two rooms are left.
        $page->call('choose', (string) $this->standard->id)->assertSee('Room 103 is not available for these dates any more.')
            ->assertSet('picked', $this->idOf('101'))->assertSee('1 of 2 rooms picked');

        // The last rooms of the type go: it is not listed any more, and the message still names the room.
        $page->set('rooms', '1')->call('search')->call('choose', (string) $this->standard->id, $this->idOf('101'))->assertSee('Review and pay');
        $this->book(['101', '102'], by: $this->lodgeOwner);
        $page->call('pay')->assertSee('Room 101 is not available for these dates any more. Nothing was paid.');
    }

    /** @return array<string, array{0: string, 1: int, 2: string, 3: string}> what is picked, how many are asked for, the field and the message */
    public static function refusedPicks(): array
    {
        return [
            'none' => ['', 1, 'picked', 'Please pick 1 room to go on.'],
            'too few' => ['101', 2, 'picked', 'Please pick 1 more room to go on.'],
            'too many' => ['101,102', 1, 'picked', 'Please pick only 1 room.'],
            'one twice' => ['101,101', 2, 'picked', 'The same room is picked twice. Please pick 2 different rooms.'],
            'another type' => ['101,Garden room', 2, 'picked', 'A room you picked is of another room type. Please pick rooms under Standard AC Room.'],
            'closed' => ['closed', 1, 'room_type', 'Room 103 is not available for these dates any more.'],
            'another lodge' => ['rival', 1, 'room_type', 'A room you picked is not available any more.'],
            'one there is not' => ['0', 1, 'room_type', 'A room you picked is not available any more.'],
        ];
    }

    #[DataProvider('refusedPicks')]
    public function test_the_action_refuses_rooms_that_cannot_be_booked(string $picks, int $asked, string $field, string $message): void
    {
        $rival = $this->roomType($this->lodgeNamed('Rival Lodge', $this->lodge->category), 'Rival type', 2, ['901']);
        $this->room('103')->update(['is_open' => false]);
        $ids = array_map(fn (string $name): int => match ($name) {
            '0' => 0,
            'closed' => (int) $this->idOf('103'),
            'rival' => (int) $rival->rooms()->value('id'),
            default => (int) $this->idOf($name),
        }, $picks === '' ? [] : explode(',', $picks));

        try {
            $this->bookIds($ids, $asked);
            $this->fail('It must be refused.');
        } catch (LodgingRefusedException $e) {
            $this->assertSame($field, $e->field);
            $this->assertStringContainsString($message, $e->getMessage());
            $this->assertStringNotContainsString('901', $e->getMessage(), 'Another lodge\'s room is not named.');
        }

        $this->assertSame(0, LodgingBooking::query()->count());
    }

    /** An address changed by hand shows the list again, with the reason. */
    public function test_picks_in_the_address_are_checked_like_any_other(): void
    {
        $rival = $this->roomType($this->lodgeNamed('Rival Lodge', $this->lodge->category), 'Rival type', 2, ['901']);
        $open = fn (string $room, string $picked, int $rooms = 1): Testable => Livewire::withQueryParams(['guests' => '1', 'rooms' => (string) $rooms, 'room' => $room, 'picked' => $picked])
            ->actingAs($this->customer)->test(BookLodging::class, ['id' => $this->lodge->id]);
        $type = (string) $this->standard->id;

        $open($type, $this->idOf('101'))->assertSee('Review and pay')->assertSee('Room 101');
        $open($type, $this->idOf('101').','.$this->idOf('102'), 2)->assertSee('Review and pay')->assertSee('Room 102');

        foreach ([[$type, 'abc,<b>'], [$type, ''], [$type, (string) $rival->rooms()->value('id')], [(string) $rival->id, (string) $rival->rooms()->value('id')], ['999', '1']] as [$room, $picked]) {
            $page = $open($room, $picked)->assertDontSee('Review and pay')->assertSee('When will you stay?')->assertDontSee('901')->assertSet('picked', '');
            $this->assertNotEmpty($page->errors()->all());
        }
    }

    public function test_signing_in_comes_back_to_the_same_rooms(): void
    {
        auth()->logout();
        $picked = $this->idOf('101').','.$this->idOf('103');

        Livewire::test(BookLodging::class, ['id' => $this->lodge->id])->set('guests', '1')->set('rooms', '2')->call('search')
            ->call('pick', $this->idOf('101'))->call('pick', $this->idOf('103'))->call('choose', (string) $this->standard->id)
            ->assertSee('Sign in to pay')->call('pay')->assertRedirect(route('customer.login'));

        $this->assertStringContainsString('picked='.urlencode($picked), json_encode(session()->all(), JSON_UNESCAPED_SLASHES));
    }

    public function test_more_rooms_cost_no_more_queries(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->page()->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $count(); // Settings are cached by the first page.
        $few = $count();

        foreach (range(401, 412) as $name) {
            LodgingRoom::query()->create(['seller_id' => $this->lodge->id, 'lodging_room_type_id' => $this->standard->id, 'name' => (string) $name]);
        }

        $this->assertSame($few, $count());
    }
}
