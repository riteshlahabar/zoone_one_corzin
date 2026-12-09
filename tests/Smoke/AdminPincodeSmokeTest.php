<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Models\PincodeCentroid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Pincode\Livewire\PincodeForm;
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

    public function test_screens_are_admin_only(): void
    {
        PincodeCentroid::query()->create(['pincode' => '411256', 'lat' => 18.6, 'lng' => 73.9, 'city' => 'Pune', 'state' => 'Maharashtra']);

        foreach ([route('admin.pincode.index'), route('admin.pincode.create'), route('admin.pincode.edit', '411256')] as $url) {
            $this->actingAs($this->marketplaceAdmin)->get($url)->assertOk();
            $this->actingAs($this->owner)->get($url)->assertForbidden();
        }
    }

    public function test_admin_adds_a_pincode_with_field_checks(): void
    {
        Livewire::actingAs($this->marketplaceAdmin)->test(PincodeForm::class)
            ->set('form.pincode', '011256')->set('form.lat', '99')->set('form.lng', '')
            ->call('submit')
            ->assertHasErrors(['form.pincode', 'form.lat', 'form.lng', 'form.city', 'form.state']);

        Livewire::actingAs($this->marketplaceAdmin)->test(PincodeForm::class)
            ->set('form.pincode', '411256')->set('form.lat', '18.6')->set('form.lng', '73.9')
            ->set('form.city', 'Pune')->set('form.state', 'Maharashtra')
            ->call('submit')->assertHasNoErrors();

        $this->assertSame('Pune', PincodeCentroid::query()->find('411256')?->city);
    }
}
