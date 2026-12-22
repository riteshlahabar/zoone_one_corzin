<?php

declare(strict_types=1);

namespace Tests\Smoke\Booking;

use App\Enums\ItemKind;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Tests\Smoke\Booking\Concerns\BuildsAServiceProvider;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Create or Save on the service form goes back to the services list
 * (owner, 22/12/2026), the same page of it the seller came from.
 *
 *   php artisan test --filter=SellerServiceSaveBackToListSmokeTest
 */
final class SellerServiceSaveBackToListSmokeTest extends TestCase
{
    use BuildsAServiceProvider;
    use MakesSubcategories;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildServiceProvider('service-save-back');
        $this->actingAs($this->owner);
    }

    /** @param array<string, mixed> $params */
    private function serviceForm(array $params = [], ?string $referer = null): mixed
    {
        return Livewire::withHeaders($referer === null ? [] : ['Referer' => $referer])
            ->test(ServiceForm::class, $params)
            ->set('form.category_id', (string) $this->ownCategory($this->serviceCategory, ItemKind::Service)->id);
    }

    public function test_creating_a_service_goes_to_the_services_list_with_its_message(): void
    {
        $this->serviceForm()
            ->set('form.name', 'Sofa Shampoo')
            ->set('form.description', 'Three-seater sofa, dry in 4 hours.')
            ->set('form.price_rupees', '699')
            ->call('submit')
            ->assertHasNoErrors()->assertRedirect(route('seller.service.index'));

        $this->get(route('seller.service.index'))->assertOk()
            ->assertSee('My services')->assertSee('"Sofa Shampoo" saved. It shows to customers while your store is published.');
    }

    public function test_saving_an_edit_goes_back_to_the_same_filtered_page(): void
    {
        $list = route('seller.service.index', ['q' => 'clean', 'f' => ['status' => 'published'], 'sort' => 'name', 'dir' => 'asc', 'page' => 2]);

        $this->serviceForm(['id' => $this->service->id], $list)->assertSet('listAddress', $list)
            ->set('form.duration_min_minutes', '120')->set('form.duration_max_minutes', '180')
            ->call('submit')->assertHasNoErrors()->assertRedirect($list);

        $this->get($list)->assertOk()->assertSee('"Deep Home Cleaning" saved.');
    }

    /** Another list, screen or site is never where Save goes. */
    public function test_an_address_of_another_list_or_site_is_ignored(): void
    {
        foreach ([
            route('seller.item.index', ['page' => 2]),
            route('seller.service.edit', ['id' => $this->service->id]),
            'https://evil.test'.parse_url(route('seller.service.index'), PHP_URL_PATH).'?page=2',
        ] as $referer) {
            $this->serviceForm(['id' => $this->service->id], $referer)->assertSet('listAddress', null)
                ->set('form.duration_min_minutes', '120')->set('form.duration_max_minutes', '180')
                ->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.service.index'));
        }
    }

    public function test_a_wrong_field_keeps_the_seller_on_the_form(): void
    {
        $this->serviceForm([], route('seller.service.index', ['page' => 2]))
            ->set('form.name', '')->set('form.price_rupees', '500')
            ->call('submit')
            ->assertHasErrors(['form.name' => 'required'])->assertNoRedirect()
            ->assertDispatched('crud-focus-invalid', field: 'name');
    }
}
