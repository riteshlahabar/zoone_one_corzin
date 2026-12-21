<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Store\Livewire\StoreList;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Seller panel → All Stores: the cards above the table pick the store the
 * panel works on, among the signed-in account's own stores only.
 *
 *   php artisan test tests/Smoke/StorePickCardsSmokeTest.php
 */
final class StorePickCardsSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildApprovedStore('store-pick');
        $this->actingAs($this->owner);
    }

    public function test_a_single_store_shows_its_card_selected(): void
    {
        $html = Livewire::test(StoreList::class)->html();

        $this->assertSame(1, substr_count($html, 'wire:click="selectStore('));
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
    }

    public function test_a_click_selects_an_own_store_and_stays_on_the_page(): void
    {
        $second = $this->storeOf($this->owner, 'Second Store');

        Livewire::test(StoreList::class)->call('selectStore', (int) $second->id)
            ->assertRedirect(route('seller.stores.index'));

        $this->assertSame('"Second Store" is selected.', session('success'));
        $this->assertSame((int) $second->id, (int) app(CurrentStore::class)->get()->id);
        $this->get(route('seller.stores.index'))->assertOk()->assertSee('Store: Second Store');
    }

    public function test_another_sellers_store_is_refused(): void
    {
        $rival = User::query()->create([
            'name' => 'Rival', 'email' => 'store-pick-rival@zooneone.test', 'password' => 'password',
            'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $theirs = $this->storeOf($rival, 'Rival Store');

        Livewire::test(StoreList::class)->assertDontSee('Rival Store')
            ->call('selectStore', (int) $theirs->id)->assertStatus(404);

        $this->assertSame((int) $this->store->id, (int) app(CurrentStore::class)->get()->id);
    }

    public function test_a_store_that_cannot_be_managed_is_disabled_and_refused(): void
    {
        $stopped = $this->storeOf($this->owner, 'Stopped Store', SellerStatus::Suspended);

        Livewire::test(StoreList::class)->assertSee('Cannot be managed: Suspended')
            ->call('selectStore', (int) $stopped->id)
            ->assertRedirect(route('seller.stores.index'));

        $this->assertSame('"Stopped Store" cannot be managed right now: Suspended.', session('warning'));
        $this->assertSame((int) $this->store->id, (int) app(CurrentStore::class)->get()->id);
    }

    private function storeOf(User $owner, string $name, SellerStatus $status = SellerStatus::Approved): Seller
    {
        $store = $this->store->replicate(['seller_account_id']);
        $store->forceFill([
            'user_id' => $owner->id, 'store_name' => $name, 'slug' => str($name)->slug()->toString(), 'status' => $status->value,
        ])->save();

        return $store;
    }
}
