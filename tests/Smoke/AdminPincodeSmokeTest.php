<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\PincodeCentroid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Pincode\Livewire\PincodeList;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/** php artisan test --testsuite=Smoke --filter=AdminPincodeSmokeTest */
final class AdminPincodeSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('admin-pincode');
    }

    public function test_the_list_is_admin_only(): void
    {
        $this->actingAs($this->marketplaceAdmin)->get(route('admin.pincode.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('admin.pincode.index'))->assertForbidden();
    }

    public function test_the_list_shows_city_state_and_sorts_by_seller_count(): void
    {
        PincodeCentroid::query()->create(['pincode' => '411001', 'lat' => 18.52, 'lng' => 73.85, 'city' => 'Pune', 'state' => 'Maharashtra']);
        PincodeCentroid::query()->create(['pincode' => '411256', 'lat' => 18.6, 'lng' => 73.9, 'city' => 'Pune', 'state' => 'Maharashtra']);

        Livewire::actingAs($this->marketplaceAdmin)->test(PincodeList::class)
            ->assertSee('411256')->assertSee('Maharashtra')->assertSee('Approved sellers')
            ->call('sortBy', 'sellers_count')
            ->assertOk()
            ->set('filters.has_sellers', 'no')
            ->assertSee('411256')->assertDontSee('411001');
    }
}
