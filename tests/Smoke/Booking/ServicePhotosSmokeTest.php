<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Enums\DeliveryType;
use App\Enums\ItemKind;
use App\Enums\ServiceLocation;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;
use App\Support\ItemPhotoUrl;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Customer\Service\Livewire\BookingCheckout;
use Modules\Customer\Service\Livewire\BookingForm;
use Modules\Customer\Service\Livewire\BookingSlot;
use Modules\Customer\Service\Livewire\ServiceDetail;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesSellerCategories;
use Tests\TestCase;

/**
 * Service photos on the seller Add/Edit service form (same machinery as
 * product photos) and on the customer service screens.
 *
 *   php artisan test --testsuite=Smoke --filter=ServicePhotosSmokeTest
 */
final class ServicePhotosSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesSellerCategories;
    use RefreshDatabase;

    private const PLACEHOLDER = 'assets/customer/placeholder.svg';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildServiceProvider('service-photos');
    }

    private function jpg(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 40);
    }

    /** @return list<?string> cover first */
    private function pathsOf(Item $item): array
    {
        return [$item->image_path, ...ItemImage::query()->where('item_id', $item->id)->orderBy('position')->pluck('path')->all()];
    }

    private function editForm(): mixed
    {
        return Livewire::actingAs($this->owner)->test(ServiceForm::class, ['id' => $this->service->id])
            ->set('form.seller_category_id', (string) $this->ownCategory($this->serviceCategory, ItemKind::Service)->id)
            ->set('form.duration_min_minutes', '120')->set('form.duration_max_minutes', '180');
    }

    public function test_each_file_is_validated_with_its_own_message(): void
    {
        $bigJpeg = UploadedFile::fake()->createWithContent('huge.jpg', "\xFF\xD8\xFF\xE0".str_repeat("\0", 2200 * 1024));

        $form = $this->editForm()
            ->assertSee('Service photos')
            ->set('incomingPhotos', [$this->jpg('ok.jpg'), UploadedFile::fake()->create('anim.gif', 5, 'image/gif'), $bigJpeg])
            ->assertHasErrors('incomingPhotos')
            ->assertSee('"anim.gif" must be a JPG, PNG or WEBP image.')
            ->assertSee('"huge.jpg" is larger than 2 MB.')
            ->assertDispatched('crud-focus-invalid', field: 'incomingPhotos');

        $this->assertCount(1, $form->get('photoOrder'));

        $form->set('incomingPhotos', array_map(fn (int $i) => $this->jpg("p{$i}.jpg"), range(1, 8)))
            ->assertSee('at most 8 photos');
        $this->assertCount(8, $form->get('photoOrder'));
    }

    public function test_cover_and_order_are_saved_and_a_replaced_photo_is_deleted(): void
    {
        $form = $this->editForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg'), $this->jpg('c.jpg')]);
        [$a, $b, $c] = $form->get('photoOrder');
        $files = $form->get('newPhotos');

        $form->call('makeCover', $c)->call('movePhoto', $b, -1)->call('submit')->assertHasNoErrors();

        $paths = $this->pathsOf($this->service->refresh());
        $this->assertSame([$files[$c]->hashName(), $files[$b]->hashName(), $files[$a]->hashName()], array_map('basename', $paths));
        foreach ($paths as $path) {
            $this->assertTrue(ItemPhotoUrl::isStored($path, (int) $this->store->id));
            $this->assertStringStartsWith('services/'.$this->store->id.'/', $path, 'Service photos go to public/uploads/services/{store}/.');
            Storage::disk('public')->assertExists($path);
        }

        // Saved photos are locked: Replace swaps the cover in place, no remove.
        $edit = $this->editForm()->assertSeeHtml('<span data-upload-label>Replace</span>')->assertDontSee('removePhoto', false);
        $edit->set('replacementPhotos.'.$edit->get('photoOrder')[0], $this->jpg('new.jpg'))->call('submit')->assertHasNoErrors();

        $after = $this->pathsOf($this->service->refresh());
        Storage::disk('public')->assertMissing($paths[0]);
        Storage::disk('public')->assertExists($after[0]);
        $this->assertStringStartsWith('services/'.$this->store->id.'/', $after[0]);
        $this->assertSame([$paths[1], $paths[2]], array_slice($after, 1));
        $this->assertSame(2, $this->service->packages()->count(), 'Packages are untouched.');
    }

    public function test_a_new_service_saves_its_photos(): void
    {
        Livewire::actingAs($this->owner)->test(ServiceForm::class)
            ->set('form.name', 'Sofa Shampoo')
            ->set('form.seller_category_id', (string) $this->ownCategory($this->serviceCategory, ItemKind::Service)->id)
            ->set('form.price_rupees', '699')
            ->set('incomingPhotos', [$this->jpg('sofa.jpg')])
            ->call('submit')
            ->assertHasNoErrors();

        $service = Item::query()->where('name', 'Sofa Shampoo')->firstOrFail();
        $this->assertTrue(ItemPhotoUrl::isStored($service->image_path, (int) $this->store->id));
    }

    public function test_another_stores_service_is_refused(): void
    {
        $rivalUser = User::query()->create([
            'name' => 'Rival', 'email' => 'rival-photos@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $rival = Seller::query()->create([
            'user_id' => $rivalUser->id, 'super_category_id' => $this->vertical->id,
            'store_name' => 'Rival Store', 'slug' => 'rival-store', 'phone' => '9900110033',
            'address_line' => '2 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra',
            'pincode' => '411001', 'lat' => '18.52', 'lng' => '73.85', 'zone_radius_km' => '5.00',
            'delivery_type' => DeliveryType::Seller->value,
        ]);
        $rivalService = Item::query()->create([
            'seller_id' => $rival->id, 'category_id' => $this->serviceCategory->id, 'kind' => 'service',
            'name' => 'Rival Cleaning', 'slug' => 'rival-cleaning', 'is_in_stock' => true,
            'unit_label' => 'service', 'price_paise' => 49900, 'duration_min_minutes' => 60, 'duration_max_minutes' => 90,
        ]);

        $this->actingAs($this->owner)->get(route('seller.service.edit', ['id' => $rivalService->id]))->assertNotFound();
        Livewire::actingAs($this->owner)->test(ServiceForm::class, ['id' => $rivalService->id])->assertNotFound();

        try {
            $this->editForm()->set('storedPhotos', ['s0' => 'services/'.$rival->id.'/x.jpg']);
            $this->fail('storedPhotos must be locked.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('locked', strtolower($e->getMessage()));
        }
    }

    public function test_customer_pages_show_stored_photos(): void
    {
        $this->editForm()->set('incomingPhotos', [$this->jpg('a.jpg'), $this->jpg('b.jpg')])->call('submit');
        [$cover, $second] = $this->pathsOf($this->service->refresh());
        $coverUrl = asset('uploads/'.$cover);

        $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertOk()
            ->assertSee($coverUrl, false)->assertSee(asset('uploads/'.$second), false);
        $this->get(route('customer.services'))->assertOk()->assertSee($coverUrl, false);
        $this->get(route('customer.services.category', ['category' => 'home-cleaning']))->assertOk()->assertSee($coverUrl, false);

        $this->actingAs($this->customer);
        $hero = '--hero-photo: url(&quot;'.$coverUrl.'&quot;)';
        Livewire::test(ServiceDetail::class, ['id' => $this->service->id])
            ->set('date', IstDate::today()->addDay()->format('Y-m-d'))->call('selectSlot', '09:00')->call('bookNow');
        Livewire::test(BookingForm::class, ['id' => $this->service->id])
            ->assertSeeHtml($hero)->assertSeeHtml('<img src="'.$coverUrl)->call('continue');
        Livewire::test(BookingSlot::class, ['id' => $this->service->id])->assertSeeHtml($hero)->call('continue');
        Livewire::test(BookingCheckout::class, ['id' => $this->service->id])
            ->assertSeeHtml($hero)->assertSeeHtml('<img src="'.$coverUrl);

        $booking = $this->placeBooking();
        foreach (['customer.booking', 'customer.booking.tracking', 'customer.booking.manage', 'customer.bookings'] as $name) {
            $this->get(route($name, ['id' => $booking->id]))->assertOk()->assertSee($coverUrl, false);
        }
    }

    public function test_customer_pages_fall_back_to_the_placeholder_and_refuse_unsafe_paths(): void
    {
        $this->service->forceFill(['image_path' => 'javascript:alert(1)'])->save();
        ItemImage::query()->create(['item_id' => $this->service->id, 'path' => 'services/1/../../.env', 'position' => 1]);

        $this->get(route('customer.services.show', ['id' => $this->service->id]))->assertOk()
            ->assertSee(asset(self::PLACEHOLDER), false)
            ->assertDontSee('javascript:alert', false)->assertDontSee('.env', false);
        $this->get(route('customer.services'))->assertOk()->assertSee(asset(self::PLACEHOLDER), false);

        $this->actingAs($this->customer);
        Livewire::test(BookingForm::class, ['id' => $this->service->id])
            ->assertDontSeeHtml('--hero-photo')->assertSeeHtml(asset(self::PLACEHOLDER));

        $this->assertNull(ItemPhotoUrl::cssUrl('https://cdn.example.test/a.jpg");background:red'));
        $this->assertSame('url("https://cdn.example.test/a.jpg")', ItemPhotoUrl::cssUrl('https://cdn.example.test/a.jpg'));
    }

    private function placeBooking(): Booking
    {
        return app(PlaceBookingAction::class)->handle(new PlaceBookingData(
            customerId: $this->customer->id,
            serviceId: $this->service->id,
            packageId: $this->basic->id,
            location: ServiceLocation::AtCustomer,
            addressId: $this->home->id,
            startsAt: CarbonImmutable::parse(IstDate::today()->addDay()->format('Y-m-d').' 13:00', IstDate::TIMEZONE),
        ));
    }
}
