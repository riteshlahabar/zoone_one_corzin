<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\SetSellerCommissionAction;
use App\Enums\BusinessType;
use App\Enums\RevenueModel;
use App\Models\CommissionSlab;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\Seller\Livewire\StoreRevenueForm;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\MakesAnAdmin;
use Tests\TestCase;

/**
 * The admin store screens name the commission slab that is really charged.
 *
 *   php artisan test --filter=AdminCommissionSourceSmokeTest
 */
final class AdminCommissionSourceSmokeTest extends TestCase
{
    use BuildsASellerStore;
    use MakesAnAdmin;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildApprovedStore('commission-source', BusinessType::Service);
        $this->actingAs($this->anAdmin());
    }

    public function test_the_business_type_slab_is_shown_where_it_is_charged(): void
    {
        $this->slab(['name' => 'Service default', 'business_type' => BusinessType::Service->value, 'rate_bps' => 1500]);
        $charged = app(SellerRepositoryContract::class)->commissionWithSource($this->store->fresh());

        $this->assertSame(1500, (int) $charged['slab']->rate_bps);
        foreach ([StoreRevenueForm::class, SellerCommissionForm::class] as $screen) {
            Livewire::test($screen, ['id' => $this->store->id])
                ->assertSee('15.00%')->assertSee('Service default')
                ->assertDontSee('Platform default');
        }
        Livewire::test(StoreRevenueForm::class, ['id' => $this->store->id])->assertDontSee('10.00%');
    }

    public function test_the_override_button_names_the_true_source(): void
    {
        $this->assertButtonSays('Platform default');

        $this->slab(['name' => 'Service default', 'business_type' => BusinessType::Service->value, 'rate_bps' => 1500]);
        $this->assertButtonSays('Service default');

        $this->slab(['name' => 'Cleaning', 'category_id' => $this->marketplaceCategory->id, 'rate_bps' => 1200]);
        $this->assertButtonSays('Category commission');
        Livewire::test(SellerCommissionForm::class, ['id' => $this->store->id])->assertDontSee('Vertical default');

        app(SetSellerCommissionAction::class)->handle($this->store, 800, Money::zero(), IstDate::today(), auth()->user());
        $this->assertButtonSays('Store override');

        $this->store->forceFill(['revenue_model' => RevenueModel::SubscriptionOnly->value])->save();
        $this->assertButtonSays('Subscription only (0%)');
    }

    private function assertButtonSays(string $source): void
    {
        Livewire::test(SellerReview::class, ['id' => $this->store->id])->assertSeeInOrder(['Commission override', $source]);
    }

    /** @param array<string, mixed> $attributes */
    private function slab(array $attributes): void
    {
        CommissionSlab::query()->create([...$attributes, 'effective_from' => IstDate::today(), 'is_active' => true]);
    }
}
