<?php

declare(strict_types=1);

namespace Tests\Smoke\Lodging;

use App\Actions\Lodging\Data\RoomData;
use App\Actions\Lodging\Data\RoomTypeData;
use App\Actions\Lodging\DeleteRoomTypeAction;
use App\Actions\Lodging\SaveRoomTypeAction;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Support\ItemPhotoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Lodging\Livewire\RoomTypeForm;
use Modules\Seller\Lodging\Livewire\RoomTypeList;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\Smoke\Lodging\Concerns\BuildsALodge;
use Tests\TestCase;

/**
 * The seller's side of room photos: each room of the room type form has its own.
 * Photos are told apart by their width.
 *
 *   php artisan test --filter=RoomPhotosSmokeTest
 */
final class RoomPhotosSmokeTest extends TestCase
{
    use BuildsALodge, MakesPictures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildLodge();
    }

    private function addForm(): Testable
    {
        return Livewire::actingAs($this->lodgeOwner)->test(RoomTypeForm::class)
            ->set('form.room_type', 'Deluxe')->set('form.price_per_night', '2000')->set('form.guests', '2')
            ->set('roomNames.r1', '201')->call('addRoom')->set('roomNames.r2', '202');
    }

    /** Rows r1, r2 and r3 are 101, 102 and 103. */
    private function editForm(): Testable
    {
        return Livewire::actingAs($this->lodgeOwner)->test(RoomTypeForm::class, ['id' => $this->standard->id]);
    }

    /** @return list<int> */
    private function widthsOf(string $room): array
    {
        return array_map(fn (string $path): int => getimagesize(Storage::disk('public')->path($path))[0], $this->room($room)->photos ?? []);
    }

    /** 101 has 41 42 43 (cover 41), 102 has 51, 103 has 53. */
    private function savePhotos(): void
    {
        $this->editForm()->set('roomPhotos.r1', [$this->jpg(41), $this->jpg(42), $this->jpg(43)])
            ->set('roomPhotos.r2', [$this->jpg(51)])->set('roomPhotos.r3', [$this->jpg(53)])->call('submit')->assertHasNoErrors();
    }

    public function test_each_room_is_saved_with_its_own_photos(): void
    {
        $form = $this->addForm()->assertSee('Add photos')->assertSee('No photos yet.')
            ->set('roomPhotos.r1', [$this->jpg(41), $this->jpg(42), $this->jpg(43)])
            ->call('submit')->assertHasErrors(['roomPhotos.r2' => 'required'])->assertHasNoErrors('roomPhotos.r1')
            ->assertSee('Add at least one photo of this room.')->assertDispatched('crud-focus-invalid', field: 'roomPhotos.r2')
            ->set('roomPhotos.r2', [$this->jpg(51)])
            ->set('roomPhotos.r2', [$this->jpg(52)]) // A second pick adds.
            ->assertHasNoErrors()->assertSee('3 of 8 photos')->assertSee('52.jpg');

        $tokens = $form->get('roomPhotoOrder');
        $form->call('makeRoomCover', 'r1', $tokens['r1'][2])       // 43 41 42
            ->call('moveRoomPhoto', 'r1', $tokens['r1'][0], 1)      // 43 42 41
            ->call('removeRoomPhoto', 'r2', $tokens['r2'][0])
            ->call('removeRoomPhoto', 'r2', $tokens['r1'][0])       // Another room's photo: ignored.
            ->call('submit')->assertHasNoErrors()->assertRedirect();

        $this->assertSame([43, 42, 41], $this->widthsOf('201'));
        $this->assertSame([52], $this->widthsOf('202'));
        $this->assertNull(LodgingRoomType::query()->where('name', 'Deluxe')->firstOrFail()->photos, 'Only rooms have photos now.');

        foreach ($this->room('201')->photos as $path) {
            $this->assertTrue(ItemPhotoUrl::isStored($path, (int) $this->lodge->id));
        }
    }

    public function test_saved_photos_are_reordered_replaced_and_removed_and_their_files_go(): void
    {
        $this->savePhotos();
        [$first, $second, $third] = $this->room('101')->photos;
        [$only] = $this->room('102')->photos;

        // Opening the form and saving it changes nothing.
        $this->editForm()->assertSee('3 of 8 photos')->call('submit')->assertHasNoErrors();
        $this->assertSame([$first, $second, $third], $this->room('101')->photos);

        $form = $this->editForm();
        $tokens = $form->get('roomPhotoOrder');
        $form->call('makeRoomCover', 'r1', $tokens['r1'][2])                  // third first second
            ->set('replacementPhotos.'.$tokens['r1'][0], $this->jpg(44))       // first becomes 44, in its place
            ->call('removeRoomPhoto', 'r1', $tokens['r1'][1])
            ->call('removeRoomPhoto', 'r2', $tokens['r2'][0])
            ->call('submit')->assertHasErrors(['roomPhotos.r2' => 'required'])->assertNoRedirect()
            ->set('roomPhotos.r2', [$this->jpg(52)])
            ->call('submit')->assertHasNoErrors();

        $this->assertSame([43, 44], $this->widthsOf('101'));
        $this->assertSame($third, $this->room('101')->photos[0]);
        $this->assertSame([52], $this->widthsOf('102'));
        Storage::disk('public')->assertMissing([$first, $second, $only])->assertExists($third);
        Storage::disk('public')->assertExists($this->standard->photos[0]);
    }

    public function test_a_bad_file_is_named_on_its_own_room_and_holds_the_save(): void
    {
        $form = $this->editForm()
            ->set('roomPhotos.r1', [$this->jpg(41)])->set('roomPhotos.r3', [$this->jpg(53)])
            ->set('roomPhotos.r2', [UploadedFile::fake()->create('scan.gif', 5, 'image/gif'), $this->jpg(51)])
            ->assertHasErrors('roomPhotos.r2')->assertHasNoErrors('roomPhotos.r1')
            ->assertSee('"scan.gif" must be a JPG, PNG or WEBP image.')
            ->assertDispatched('crud-focus-invalid', field: 'roomPhotos.r2');
        $this->assertCount(1, $form->get('roomPhotoOrder')['r2'], 'The good file is kept.');

        $form->call('submit')->assertHasErrors('roomPhotos.r2')->assertNoRedirect()
            ->assertDispatched('crud-focus-invalid', field: 'roomPhotos.r2');
        $this->assertNull($this->room('101')->photos);

        // Another room goes: the message stays with its own. A bad Replace shows on the tile.
        [$token] = $form->call('removeRoom', 'r1')->assertHasErrors('roomPhotos.r2')->get('roomPhotoOrder')['r2'];
        $form->set('replacementPhotos.'.$token, UploadedFile::fake()->create('big.jpg', 11000, 'image/jpeg'))
            ->assertHasErrors('newPhotos.'.$token)->assertDispatched('crud-focus-invalid', field: 'newPhotos.'.$token)
            ->set('replacementPhotos.'.$token, $this->jpg(59))
            ->set('roomPhotos.r2', array_map(fn (int $w): UploadedFile => $this->jpg($w), range(60, 67)))
            ->assertSee('you can add at most 8 photos')->assertSee('8 of 8 photos')
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(range(59, 66), collect($this->widthsOf('102'))->sort()->values()->all());
        $this->assertSame(0, LodgingRoom::query()->where('name', '101')->count());
    }

    /** A picture that cannot be opened in the second room undoes the first room's files too. */
    public function test_a_damaged_photo_or_a_refused_name_leaves_no_file_behind(): void
    {
        $before = Storage::disk('public')->allFiles();
        $form = $this->editForm()->set('roomPhotos.r1', [$this->jpg(41)])->set('roomPhotos.r3', [$this->jpg(53)])
            ->set('roomPhotos.r2', [$this->upload('damaged.jpg', $this->jpgClaiming(1600, 1200))])->assertHasNoErrors();
        [$token] = $form->get('roomPhotoOrder')['r2'];

        $form->call('submit')->assertHasErrors('newPhotos.'.$token)
            ->assertDispatched('crud-focus-invalid', field: 'newPhotos.'.$token)->assertNoRedirect();
        $this->assertSame($before, Storage::disk('public')->allFiles());

        $form->call('removeRoomPhoto', 'r2', $token)->set('roomPhotos.r2', [$this->jpg(52)])->set('roomNames.r2', 'garden ROOM')
            ->call('submit')->assertHasErrors('roomNames.r2')->assertNoRedirect();
        $this->assertSame($before, Storage::disk('public')->allFiles());

        $form->set('roomNames.r2', '102')->call('submit')->assertHasNoErrors();
        $this->assertSame([41], $this->widthsOf('101'));
    }

    public function test_photos_stay_with_their_room_when_rows_and_names_change(): void
    {
        $this->savePhotos();
        [$cover] = $this->room('102')->photos;
        $gone = $this->room('101')->photos;
        $id = $this->room('102')->id;

        // 101 goes with its photos, 102 is renamed, and a file still uploading for the row that went is dropped.
        $form = $this->editForm()->call('removeRoom', 'r1')->set('roomPhotos.r1', [$this->jpg(99)])
            ->set('roomNames.r2', '105')->call('addRoom')->set('roomNames.r4', '101');
        $this->assertSame([], $form->get('newPhotos'));
        $form->set('roomPhotos.r4', [$this->jpg(44)])->call('submit')->assertHasNoErrors();

        $this->assertSame([$cover], $this->room('105')->photos);
        $this->assertSame($id, $this->room('105')->id);
        $this->assertSame([44], $this->widthsOf('101'), 'Typed in again: only the photo picked for the new row.');
        Storage::disk('public')->assertMissing($gone)->assertExists($cover);
    }

    public function test_another_rooms_or_types_photo_cannot_be_claimed(): void
    {
        $this->savePhotos();
        [$other] = $this->room('102')->photos;
        [$types] = $this->standard->refresh()->photos;
        $rooms = LodgingRoom::query()->where('lodging_room_type_id', $this->standard->id)->orderBy('id')->get();
        $own = $rooms[0]->photos;

        app(SaveRoomTypeAction::class)->handle((int) $this->lodge->id, new RoomTypeData('Standard AC Room', 150000, 2, $rooms->map(
            fn (LodgingRoom $room, int $i): RoomData => new RoomData($room->name, (int) $room->id, $i === 0 ? [$other, $types, 'products/1/theirs.jpg', ...$own] : null),
        )->all()), (int) $this->standard->id);

        $this->assertSame($own, $this->room('101')->photos);
        $this->assertSame([$other], $this->room('102')->photos, 'Null leaves them alone.');

        try {
            $this->editForm()->set('roomPhotoOrder', ['r1' => []]);
            $this->fail('The tokens must be locked.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('locked', strtolower($e->getMessage()));
        }

        $this->expectException(LodgingRefusedException::class);
        app(SaveRoomTypeAction::class)->handle((int) $this->lodge->id, new RoomTypeData('Other', 150000, 2, [new RoomData('301', null, array_fill(0, 9, $this->jpg(40)))]));
    }

    public function test_deleting_the_type_deletes_the_photos_of_its_rooms(): void
    {
        $this->savePhotos();
        app(DeleteRoomTypeAction::class)->handle((int) $this->lodge->id, (int) $this->standard->id);

        $this->assertSame([$this->family->photos[0]], Storage::disk('public')->allFiles());
    }

    /** The file has no photos: a room it names keeps its own, one it leaves out goes with them. */
    public function test_an_import_leaves_the_photos_of_the_rooms_alone(): void
    {
        $this->savePhotos();
        $kept = $this->room('101')->photos;
        $gone = $this->room('102')->photos;
        $file = UploadedFile::fake()->createWithContent('rooms.csv', "Room type,Price per night,Guests,Rooms\nStandard AC Room,1800,2,\"101, 103, 104\"\n");

        Livewire::actingAs($this->lodgeOwner)->test(RoomTypeList::class)->call('openImport')->set('importFile', $file)->call('import')->assertHasNoErrors();

        $this->assertSame(180000, $this->standard->refresh()->price_per_night_paise);
        $this->assertSame($kept, $this->room('101')->photos);
        $this->assertNull($this->room('104')->photos);
        Storage::disk('public')->assertExists([...$kept, ...$this->standard->photos])->assertMissing($gone);
    }
}
