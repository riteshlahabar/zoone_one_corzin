<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\DeliveryType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Customer\Store\Livewire\StoreProfile;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Modules\Seller\Store\Livewire\StoreStorefrontForm;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * The storefront screen (logo, cover, description, prep time), what the
 * customer pages show of it, and the home-delivery / pickup switches.
 *
 *   php artisan test --testsuite=Smoke --filter=StoreStorefrontSmokeTest
 */
final class StoreStorefrontSmokeTest extends TestCase
{
    use BuildsACustomerBasket, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildBasketFixture('storefront');
    }

    public function test_new_stores_default_to_thirty_minutes_and_no_images(): void
    {
        $this->assertSame(30, $this->store->prep_minutes);
        $this->assertNull($this->store->logoUrl());
        $this->assertNull($this->store->coverUrl());
    }

    public function test_the_seller_uploads_a_logo_and_cover_and_writes_a_description(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreStorefrontForm::class)
            ->assertSet('form.prep_minutes', '30')
            // No images yet: both buttons read Upload.
            ->assertSeeHtml('<span data-upload-label>Upload</span>')
            ->assertDontSeeHtml('<span data-upload-label>Replace</span>')
            ->set('form.logo', UploadedFile::fake()->image('logo.png', 200, 200))
            ->set('form.cover', UploadedFile::fake()->image('cover.jpg', 1500, 500))
            ->set('form.description', 'Fresh breads baked every morning.')
            ->set('form.prep_minutes', '45')
            ->call('submit')
            ->assertHasNoErrors();

        $store = $this->store->fresh();

        $this->assertStringStartsWith("stores/{$store->id}/logo-", $store->logo_path);
        $this->assertStringEndsWith('.png', $store->logo_path);
        $this->assertStringStartsWith("stores/{$store->id}/cover-", $store->cover_path);
        Storage::disk('public')->assertExists([$store->logo_path, $store->cover_path]);
        $this->assertSame('Fresh breads baked every morning.', $store->description);
        $this->assertSame(45, $store->prep_minutes);

        // Saved images are locked: both buttons read Replace, nothing offers removal.
        // A replacement deletes the file it replaces; the untouched cover stays.
        $oldLogo = $store->logo_path;
        $cover = $store->cover_path;
        Livewire::actingAs($this->owner)
            ->test(StoreStorefrontForm::class)
            ->assertSeeHtml('<span data-upload-label>Replace</span>')
            ->assertDontSeeHtml('<span data-upload-label>Upload</span>')
            ->assertDontSee('Remove the current')
            ->set('form.logo', UploadedFile::fake()->image('new.webp', 100, 100))
            ->call('submit')
            ->assertHasNoErrors();

        $store->refresh();
        Storage::disk('public')->assertMissing($oldLogo);
        Storage::disk('public')->assertExists($store->logo_path);
        $this->assertSame($cover, $store->cover_path);
        Storage::disk('public')->assertExists($cover);
    }

    public function test_the_storefront_form_refuses_bad_files_and_values_by_field(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreStorefrontForm::class)
            ->set('form.logo', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))
            ->set('form.cover', UploadedFile::fake()->image('cover.png')->size(10500))
            ->set('form.description', str_repeat('a', 1001))
            ->set('form.prep_minutes', '2')
            ->call('submit')
            ->assertHasErrors([
                'form.logo' => 'image',
                'form.cover' => 'max',
                'form.description' => 'max',
                'form.prep_minutes' => 'min',
            ])
            ->assertDispatched('crud-focus-invalid', field: 'logo');

        $this->assertNull($this->store->fresh()->logo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_cover_too_small_for_the_store_page_is_refused_with_both_sizes(): void
    {
        Livewire::actingAs($this->owner)->test(StoreStorefrontForm::class)
            ->set('form.logo', UploadedFile::fake()->image('logo.png', 60, 60))
            ->set('form.cover', UploadedFile::fake()->image('cover.jpg', 300, 100))
            ->call('submit')
            ->assertHasNoErrors('form.logo')
            ->assertSee('The cover image must be at least 900 × 300 px, or it will look blurred. This picture is 300 × 100 px.');

        $this->assertNull($this->store->fresh()->cover_path);
    }

    public function test_the_customer_pages_show_the_storefront_with_fallbacks(): void
    {
        $profile = route('customer.store', ['id' => $this->store->id]);

        // No images yet: the neutral placeholder cover and the initial tile.
        $this->get($profile)->assertOk()
            ->assertSee('assets/customer/placeholder.svg', false)
            ->assertDontSee('images.unsplash.com', false)
            ->assertSee('class="brandmark" aria-hidden="true">S<', false)
            ->assertSeeText('~30 min');

        $this->store->update([
            'logo_path' => 'stores/'.$this->store->id.'/logo-abc.png',
            'cover_path' => 'stores/'.$this->store->id.'/cover-abc.png',
            'description' => 'Family bakery since 1990.',
            'prep_minutes' => 25,
        ]);

        $this->get($profile)->assertOk()
            ->assertSee('/uploads/stores/'.$this->store->id.'/logo-abc.png', false)
            ->assertSee('/uploads/stores/'.$this->store->id.'/cover-abc.png', false)
            ->assertSeeText('~25 min');

        Livewire::test(StoreProfile::class, ['id' => $this->store->id])
            ->call('showTab', 'about')
            ->assertSeeText('Family bakery since 1990.');

        $this->get(route('customer.stores'))->assertOk()
            ->assertSee('/uploads/stores/'.$this->store->id.'/cover-abc.png', false)
            ->assertSeeText('Ready in ~25 min');
    }

    public function test_the_two_switches_set_delivery_type_and_both_off_is_refused(): void
    {
        Livewire::actingAs($this->owner)
            ->test(StoreProfileForm::class)
            ->set('form.offers_delivery', false)
            ->set('form.offers_pickup', false)
            ->call('submit')
            ->assertHasErrors(['form.offers_pickup' => 'accepted_if']);

        $this->assertSame(DeliveryType::Seller, $this->store->fresh()->delivery_type);

        Livewire::actingAs($this->owner)
            ->test(StoreProfileForm::class)
            ->set('form.offers_delivery', false)
            ->set('form.offers_pickup', true)
            ->call('submit')
            ->assertHasNoErrors();

        $store = $this->store->fresh();
        $this->assertSame(DeliveryType::Pickup, $store->delivery_type);
        // Checkout only offers what the store offers.
        $this->assertTrue($store->offers(DeliveryType::Pickup));
        $this->assertFalse($store->offers(DeliveryType::Seller));
    }
}
