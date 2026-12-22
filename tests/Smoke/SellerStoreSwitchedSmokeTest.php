<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\ItemKind;
use App\Models\Coupon;
use App\Models\Seller;
use App\Models\SellerHoliday;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Seller\Booking\Livewire\BookingRulesForm;
use Modules\Seller\Booking\Livewire\ServicePackages;
use Modules\Seller\Booking\Livewire\SlotSchedule;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Modules\Seller\Catalog\Livewire\StockBoard;
use Modules\Seller\Marketing\Livewire\CouponForm;
use Modules\Seller\Marketing\Livewire\CouponList;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Store\Livewire\SalesCoverage;
use Modules\Seller\Store\Livewire\StoreHolidays;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Modules\Seller\Store\Livewire\StoreShutter;
use Modules\Seller\Store\Livewire\StoreStorefrontForm;
use Modules\Seller\Store\Livewire\StoreTimingsForm;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Modules\Seller\Wallet\Livewire\WithdrawalForm;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\TestCase;

/**
 * Two tabs, two stores: a form opened for one store never saves into the
 * store another tab has opened since (StaysOnItsStore).
 *
 *   php artisan test --filter=SellerStoreSwitchedSmokeTest
 */
final class SellerStoreSwitchedSmokeTest extends TestCase
{
    use BuildsAnOrder, BuildsSellerStaff, RefreshDatabase;

    private Seller $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('switched');
        $this->second = $this->makeSecondStore();
        $this->actingAs($this->owner);
        $this->open($this->store);
    }

    public function test_the_profile_of_one_store_is_not_saved_into_another(): void
    {
        $form = Livewire::test(StoreProfileForm::class)->set('form.store_name', 'First Renamed');

        $this->open($this->second);
        $form->call('submit')->assertDispatched('seller-store-switched')->assertNoRedirect();
        $this->assertSame(['Smoke Kitchen', 'Second Shop'], [$this->store->fresh()->store_name, $this->second->fresh()->store_name]);

        // Back on its own store, the same form with what was typed saves.
        $this->open($this->store);
        $form->call('submit')->assertHasNoErrors()->assertRedirect(route('seller.store.profile'));
        $this->assertSame(['First Renamed', 'Second Shop'], [$this->store->fresh()->store_name, $this->second->fresh()->store_name]);
    }

    public function test_no_other_screen_writes_to_the_store_opened_since(): void
    {
        $item = $this->makePublishedItem();
        $service = $this->makePublishedItem('Repair');
        $service->forceFill(['kind' => ItemKind::Service->value])->save();
        $open = (bool) $this->second->is_open;

        $screens = [
            [StoreStorefrontForm::class, [], 'submit', []], [StoreTimingsForm::class, [], 'submit', []],
            [StoreHolidays::class, [], 'add', []], [StoreShutter::class, [], 'toggle', []],
            [SalesCoverage::class, [], 'save', []], [BookingRulesForm::class, [], 'save', []],
            [SlotSchedule::class, [], 'create', []], [ItemForm::class, [], 'submit', []],
            [ItemForm::class, ['id' => $item->id], 'submit', []], [ItemVariants::class, ['itemId' => $item->id], 'save', []],
            [ItemList::class, [], 'rowAction', ['delete', $item->id]], [StockBoard::class, [], 'rowAction', ['delete', $item->id]],
            [ServiceForm::class, ['id' => $service->id], 'submit', []],
            [ServicePackages::class, ['serviceId' => $service->id], 'savePackage', []],
            [CouponForm::class, [], 'submit', []], [CouponList::class, [], 'rowAction', ['delete', 1]],
            [WithdrawalForm::class, [], 'submit', []], [SubscriptionPlans::class, [], 'subscribe', []],
        ];

        foreach ($screens as [$class, $mount, $method, $arguments]) {
            $this->open($this->store);
            $screen = Livewire::test($class, $mount);
            $this->open($this->second);
            $screen->call($method, ...$arguments)->assertDispatched('seller-store-switched')->assertHasNoErrors()->assertNoRedirect();
        }

        $this->assertSame($open, (bool) $this->second->fresh()->is_open);
        $this->assertSame([0, 0], [Coupon::query()->count(), SellerHoliday::query()->count()]);
        $this->assertNotNull($item->fresh());
    }

    public function test_the_browser_cannot_name_the_store_itself(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(StoreProfileForm::class)->set('openedStoreId', $this->second->id);
    }

    /** What another tab does. */
    private function open(Seller $store): void
    {
        $this->assertTrue(app(CurrentStore::class)->select((int) $store->id));
    }
}
