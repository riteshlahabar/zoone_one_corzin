<?php

declare(strict_types=1);

namespace Tests\Smoke\Lodging\Concerns;

use App\Actions\Lodging\Data\PlaceLodgingBookingData;
use App\Actions\Lodging\PlaceLodgingBookingAction;
use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\LodgingBooking;
use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Smoke\Concerns\BuildsEveryStatus;

/**
 * Lake Lodge, taking bookings and paid online: Standard AC Room (2 guests, rooms
 * 101, 102, 103) and Family Room (4 guests, room Garden room). Photos are told
 * apart by their file names or widths.
 */
trait BuildsALodge
{
    use BuildsEveryStatus;

    private Seller $lodge;

    private User $lodgeOwner;

    private LodgingRoomType $standard;

    private LodgingRoomType $family;

    private function buildLodge(): void
    {
        config(['payment.driver' => 'simulated']);
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('lodge');
        $this->customer->forceFill(['phone' => '9900110044'])->save();
        $root = Category::query()->create([
            'business_type' => BusinessType::Lodging->value, 'name' => 'Lodges', 'slug' => 'lodges', 'sort_order' => 4, 'is_active' => true,
        ]);
        $this->lodge = $this->lodgeNamed('Lake Lodge', $root);
        $this->lodgeOwner = User::query()->findOrFail($this->lodge->user_id);
        $this->standard = $this->roomType($this->lodge, 'Standard AC Room', 2, ['101', '102', '103']);
        $this->family = $this->roomType($this->lodge, 'Family Room', 4, ['Garden room']);
    }

    private function lodgeNamed(string $name, Category $root): Seller
    {
        $lodge = $this->storeIn(SellerStatus::Approved, $root, $name);
        $this->row('lodging_settings', ['seller_id' => $lodge->id, 'check_in_time' => '12:00', 'check_out_time' => '11:00', 'cancel_window_hours' => 24]);

        return $lodge;
    }

    /** @param  list<string>  $rooms */
    private function roomType(Seller $lodge, string $name, int $guests, array $rooms): LodgingRoomType
    {
        $type = LodgingRoomType::query()->create(['seller_id' => $lodge->id, 'name' => $name, 'price_per_night_paise' => 150000,
            'max_guests' => $guests, 'photos' => [$this->photoFile($lodge, str($name)->studly()->value())]]);

        foreach ($rooms as $room) {
            $type->rooms()->create(['seller_id' => $lodge->id, 'name' => $room]);
        }

        return $type;
    }

    private function room(string $name): LodgingRoom
    {
        return LodgingRoom::query()->where('seller_id', $this->lodge->id)->where('name', $name)->firstOrFail();
    }

    /** Puts a stored photo on the disk and gives its path. */
    private function photoFile(Seller $lodge, string $name): string
    {
        Storage::disk('public')->put($path = "products/{$lodge->id}/{$name}.jpg", $this->jpg(50)->getContent());

        return $path;
    }

    private function givePhoto(string $room): string
    {
        $path = $this->photoFile($this->lodge, 'own'.str($room)->studly());
        $this->room($room)->update(['photos' => [$path]]);

        return $path;
    }

    private function jpg(int $width): UploadedFile
    {
        return UploadedFile::fake()->image("{$width}.jpg", $width, 40);
    }

    /** @param  list<string>  $rooms  names of the rooms of one type, for tomorrow night */
    private function book(array $rooms, ?int $asked = null, ?LodgingRoomType $type = null, ?User $by = null): LodgingBooking
    {
        return $this->bookIds(array_map(fn (string $name): int => (int) $this->room($name)->id, $rooms), $asked ?? count($rooms), $type, $by);
    }

    /** @param  list<int>  $roomIds */
    private function bookIds(array $roomIds, int $asked, ?LodgingRoomType $type = null, ?User $by = null): LodgingBooking
    {
        return app(PlaceLodgingBookingAction::class)->handle(new PlaceLodgingBookingData(
            (int) ($by ?? $this->customer)->id, (int) $this->lodge->id, (int) ($type ?? $this->standard)->id,
            IstDate::today()->addDay(), IstDate::today()->addDays(2), 1, $asked, $roomIds, 'Asha', '9900110044',
        ));
    }
}
