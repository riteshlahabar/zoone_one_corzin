<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Booking\Livewire\ServicePackages;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * A Services store adds services on their own form: no stock, but duration,
 * places and visit fee, plus a "Standard" package so it can be booked at once.
 *
 *   php artisan test --filter=SellerServiceFormSmokeTest
 */
final class SellerServiceFormSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesSubcategories;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-form');
        $this->actingAs($this->owner);
    }

    public function test_a_service_store_is_sent_to_the_service_form(): void
    {
        $this->get(route('seller.item.create'))->assertRedirect(route('seller.service.create'));
        $this->get(route('seller.item.edit', ['id' => $this->service->id]))
            ->assertRedirect(route('seller.service.edit', ['id' => $this->service->id]));

        $this->get(route('seller.service.create'))->assertOk()
            ->assertSee('Add service')->assertSee("What's included")
            ->assertSee('Shortest time (minutes)')->assertDontSee('Stock quantity');

        $this->get(route('seller.item.index'))->assertOk()->assertSee('Add service');
    }

    public function test_a_product_store_never_sees_the_service_form(): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => BusinessType::Product->value])->save();

        $this->get(route('seller.service.create'))->assertRedirect(route('seller.item.create'));
    }

    public function test_creating_a_service_saves_its_details_and_a_standard_package(): void
    {
        Livewire::test(ServiceForm::class)
            ->set('form.name', 'Sofa Shampoo')
            ->set('form.category_id', (string) $this->ownCategory($this->serviceCategory, ItemKind::Service)->id)
            ->set('form.description', 'Three-seater sofa, dry in 4 hours.')
            ->set('form.price_rupees', '699')
            ->set('form.compare_at_rupees', '999')
            ->set('form.duration_min_minutes', '45')
            ->set('form.duration_max_minutes', '75')
            ->set('form.service_location', 'both')
            ->set('form.visit_fee_rupees', '49')
            ->call('submit')
            ->assertHasNoErrors();

        $service = Item::query()->where('name', 'Sofa Shampoo')->firstOrFail();
        $this->assertSame('service', $service->unit_label);
        $this->assertSame(ItemKind::Service, $service->kind);
        $this->assertSame(99900, (int) $service->compare_at_price_paise);
        $this->assertSame([45, 75], [(int) $service->duration_min_minutes, (int) $service->duration_max_minutes]);
        $this->assertTrue((bool) $service->serves_at_customer && (bool) $service->serves_at_provider);
        $this->assertSame(4900, (int) $service->visit_fee_paise);

        $package = $service->packages()->sole();
        $this->assertSame(ItemKind::Service, $package->kind);
        $this->assertSame(['Standard', 69900, 75], [$package->name, (int) $package->price_paise, (int) $package->duration_max_minutes]);
    }

    public function test_each_field_has_its_own_message(): void
    {
        Livewire::test(ServiceForm::class)
            ->set('form.price_rupees', '500')
            ->set('form.compare_at_rupees', '400')
            ->set('form.duration_min_minutes', '90')
            ->set('form.duration_max_minutes', '60')
            ->set('form.service_location', 'nowhere')
            ->call('submit')
            ->assertHasErrors([
                'form.name' => 'required',
                'form.compare_at_rupees', 'form.duration_max_minutes', 'form.service_location',
            ])
            // Optional: the service is then listed under the main category.
            ->assertHasNoErrors('form.category_id')
            ->assertDispatched('crud-focus-invalid', field: 'name')
            // A one-type store is preset: no Product / Service choice.
            ->assertDontSee('What are you adding?');
    }

    public function test_editing_keeps_packages_and_another_stores_service_is_not_found(): void
    {
        Livewire::test(ServiceForm::class, ['id' => $this->service->id])
            ->set('form.category_id', (string) $this->ownCategory($this->serviceCategory, ItemKind::Service)->id)
            ->assertSet('form.name', 'Deep Home Cleaning')
            ->set('form.duration_min_minutes', '120')
            ->set('form.duration_max_minutes', '180')
            ->call('submit')
            ->assertHasNoErrors();
        $this->assertSame(2, $this->service->packages()->count());

        $this->get(route('seller.service.edit', ['id' => $this->basic->id]))->assertNotFound();
        $this->get(route('seller.service.edit', ['id' => 999999]))->assertNotFound();
        Livewire::test(ServicePackages::class, ['serviceId' => 999999])->assertNotFound();
    }
}
