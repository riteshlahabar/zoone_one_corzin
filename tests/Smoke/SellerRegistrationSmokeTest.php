<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Seller\CreateStoreAction;
use App\Actions\Seller\Data\StoreData;
use App\Actions\Seller\DecideSellerAccountAction;
use App\Actions\Seller\DecideStorePublishAction;
use App\Enums\BusinessType;
use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerAccountEvent;
use App\Models\User;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Store\Livewire\StoreCreateForm;
use Modules\Seller\Store\Livewire\StoreView;
use Tests\Smoke\Concerns\ApprovesProducts;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * Opening a store: what /seller/register writes.
 *
 * The refusals are in SellerRegistrationRefusalsSmokeTest; the approval half
 * of the flow (/seller/status, /seller/kyc, the admin's approve and reject
 * screens) was built first and is covered by SellerKycSmokeTest and
 * AdminPanelSmokeTest. This file covers the half that was missing — that a
 * store can be created at all, and that it is created unable to trade.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerRegistrationSmokeTest extends TestCase
{
    use ApprovesProducts, OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
    }

    /** The screen a guest clicking "Become a Seller" lands on. */
    public function test_the_registration_screen_loads_for_a_guest(): void
    {
        $this->get(route('seller.register'))->assertOk();
    }

    /**
     * A signed-in seller has no business on it — `guest` sends them away
     * rather than letting them open a second store from inside the panel.
     */
    public function test_a_signed_in_user_is_redirected_away(): void
    {
        $user = User::query()->create([
            'name' => 'Existing',
            'email' => 'existing@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('seller.register'))
            ->assertRedirect();
    }

    /**
     * Multiple stores (requirement 2): registration opens the seller account
     * only — no business type, category or store — signs the owner in and
     * opens the Seller Panel on the account status screen.
     */
    public function test_registering_opens_a_pending_account_without_a_store(): void
    {
        $this->fillTheForm(['email' => 'Anil@Example.COM'])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('seller.status'));

        $account = SellerAccount::query()->sole();

        $this->assertSame(SellerStatus::Pending, $account->status);
        $this->assertSame(0, Seller::query()->count(), 'No store is created at registration.');

        $owner = $account->owner;
        $this->assertSame(UserRole::Seller, $owner->role);
        $this->assertTrue($owner->is_active);
        $this->assertAuthenticatedAs($owner);
        $this->assertSame('anil@example.com', $owner->email);
        $this->assertTrue(Hash::check('opensesame', $owner->password));

        // The panel opens with the KYC message and a disabled Add Store.
        $this->get(route('seller.status'))->assertOk()
            ->assertSee('Complete your KYC verification to create your first store and start selling on our marketplace.')
            ->assertSee('Complete KYC');
        $this->get(route('seller.stores.index'))->assertOk()->assertSee('Add Store');
        $this->get(route('seller.stores.create'))->assertRedirect(route('seller.stores.index'));
        $this->get(route('seller.dashboard'))->assertRedirect(route('seller.status'));
    }

    /** Account history starts with one "registered" event by the seller, on the account. */
    public function test_registering_records_one_seller_event(): void
    {
        $this->register();

        $event = SellerAccountEvent::query()->sole();
        $account = SellerAccount::query()->sole();

        $this->assertSame(SellerEvent::Registered, $event->event);
        $this->assertSame(SellerEventActor::Seller, $event->actor_type);
        $this->assertSame((int) $account->user_id, (int) $event->actor_user_id);
        $this->assertSame((int) $account->id, (int) $event->seller_account_id);
        $this->assertNull($event->seller_id);
    }

    /** Requirements 3 and 5: KYC approval unlocks Add Store; the store gets its own type and one category, unpublished. */
    public function test_after_kyc_approval_the_seller_adds_stores_of_different_types(): void
    {
        $this->register();
        $account = SellerAccount::query()->sole();
        $this->giveAccountVerifiedKyc($account);
        app(DecideSellerAccountAction::class)->approve($account, $this->anAdmin());

        $food = Category::query()->create(['business_type' => 'food', 'name' => 'Restaurants', 'slug' => 'restaurants', 'sort_order' => 1, 'is_active' => true]);

        $this->get(route('seller.status'))->assertSee('Your KYC is approved.');

        Livewire::test(StoreCreateForm::class)
            ->set('form.business_type', 'food')
            ->set('form.category_id', (string) $food->id)
            ->set('form.store_name', 'Sharma Kitchen')
            ->set('form.address_line', '12 Shivaji Road')
            ->set('form.address_line_2', 'Kothrud')->set('form.city', 'Pune')
            ->set('form.district', 'Pune')->set('form.state', 'Maharashtra')->set('form.pincode', '411001')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test(StoreCreateForm::class)
            ->set('form.business_type', 'product')
            ->set('form.category_id', (string) $this->registrationCategory->id)
            ->set('form.store_name', 'Sharma Kitchen')
            ->set('form.address_line', '1 MG Road')
            ->set('form.address_line_2', 'Kothrud')->set('form.city', 'Pune')
            ->set('form.district', 'Pune')->set('form.state', 'Maharashtra')->set('form.pincode', '411001')
            ->call('submit')
            ->assertHasNoErrors();

        $stores = $account->stores()->get();
        $this->assertCount(2, $stores);
        $this->assertSame([BusinessType::Food, BusinessType::Product], $stores->map->businessType()->all());
        $this->assertSame(['sharma-kitchen', 'sharma-kitchen-'.$stores[1]->id], $stores->pluck('slug')->all(), 'A taken name gets the store id (#70).');
        $this->assertSame([(int) $food->id, (int) $this->registrationCategory->id], $stores->map(fn ($s) => (int) $s->category_id)->all());
        $this->assertTrue($stores->every(fn ($s) => $s->status === SellerStatus::Approved && ! $s->is_published));
        $this->assertSame('18.5204000', $stores[0]->lat, 'Placed on the pincode centroid.');
    }

    /** Owner, 16-12-2026: Add Store asks for one category; a tampered request cannot add more. */
    public function test_add_store_asks_for_one_category_and_ignores_any_others_sent(): void
    {
        $this->register();
        $account = SellerAccount::query()->sole();
        $this->giveAccountVerifiedKyc($account);
        app(DecideSellerAccountAction::class)->approve($account, $this->anAdmin());

        $food = Category::query()->create(['business_type' => 'food', 'name' => 'Restaurants', 'slug' => 'restaurants', 'sort_order' => 1, 'is_active' => true]);
        $bakery = Category::query()->create(['business_type' => 'food', 'name' => 'Bakery', 'slug' => 'bakery', 'sort_order' => 2, 'is_active' => true]);
        Category::query()->create(['parent_id' => $food->id, 'name' => 'Thali meals', 'slug' => 'thali-meals', 'sort_order' => 1, 'is_active' => true]);
        Category::query()->create(['parent_id' => $bakery->id, 'name' => 'Birthday cakes', 'slug' => 'birthday-cakes', 'sort_order' => 1, 'is_active' => true]);

        Livewire::test(StoreCreateForm::class)
            ->assertDontSee('More categories')
            ->assertDontSeeHtml('extra_category_ids')
            ->assertSee('Choose a category to see its subcategories.')
            ->set('form.business_type', 'food')
            ->set('form.category_id', (string) $food->id)
            ->assertSee('Thali meals')
            ->set('form.extra_category_ids', [(string) $bakery->id, (string) $this->registrationCategory->id])
            ->assertDontSee('Birthday cakes')
            ->set('form.store_name', 'Sharma Kitchen')
            ->set('form.address_line', '12 Shivaji Road')
            ->set('form.address_line_2', 'Kothrud')->set('form.city', 'Pune')
            ->set('form.district', 'Pune')->set('form.state', 'Maharashtra')->set('form.pincode', '411001')
            ->call('submit')
            ->assertHasNoErrors();

        $store = $account->stores()->sole();
        $this->assertSame((int) $food->id, (int) $store->category_id);
        $this->assertSame(0, $store->extraCategories()->count(), 'Other categories in the request have no effect.');
    }

    /** Requirements 10–12: publishing needs the minimum of eligible listings, checked on the backend. */
    public function test_publishing_needs_the_minimum_listings_and_unpublishing_hides_the_store(): void
    {
        $this->register();
        $account = SellerAccount::query()->sole();
        $this->giveAccountVerifiedKyc($account);
        app(DecideSellerAccountAction::class)->approve($account, $this->anAdmin());
        BusinessSetting::query()->updateOrCreate(['id' => 1], [...BusinessSetting::DEFAULTS, 'min_listings_to_publish' => 2]);
        app(BusinessSettingRepositoryContract::class)->forget();

        $store = app(CreateStoreAction::class)->handle($account, StoreData::fromArray([
            'business_type' => 'product', 'category_id' => $this->registrationCategory->id, 'store_name' => 'Sharma Dairy',
            'phone' => '9876543210', 'address_line' => '12 Shivaji Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
        ]));
        $shelf = Category::query()->create(['parent_id' => $this->registrationCategory->id, 'name' => 'Milk', 'slug' => 'milk', 'sort_order' => 1, 'is_active' => true]);
        $add = fn (string $name) => $this->approveProduct(
            app(UpsertItemAction::class)->handle(ItemData::fromArray([
                'seller_id' => $store->id, 'category_id' => $shelf->id, 'name' => $name, 'unit_label' => '1 l', 'price_rupees' => '60', 'stock_qty' => '5',
            ])));

        $add('Cow milk');
        $page = Livewire::test(StoreView::class, ['id' => $store->id])
            ->assertSeeHtml('Required items: <b>2</b>')
            ->assertSee('Add 1 more product to unlock publishing and make your store available to customers.')
            ->assertSeeHtml('disabled')
            ->call('publish');
        $this->assertFalse($store->refresh()->is_published, 'The backend refuses below the minimum.');

        $add('Buffalo milk');
        $page->call('publish');
        $this->assertFalse($store->refresh()->is_published, 'The first time, ZooneOne approves it.');
        app(DecideStorePublishAction::class)->approve((int) $store->id, $store->publish_requested_at?->getTimestamp(), $this->anAdmin());
        $this->assertTrue($store->refresh()->is_published);
        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $store->id));

        Livewire::test(StoreView::class, ['id' => $store->id])->call('unpublish');
        $this->assertFalse($store->refresh()->is_published);
        $this->assertNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $store->id));
        $this->assertSame(2, Item::query()->where('seller_id', $store->id)->count(), 'Nothing is deleted.');
    }

    /** Another account's store can never be opened, published or switched to. */
    public function test_another_sellers_store_is_out_of_reach(): void
    {
        $this->register(['email' => 'one@zooneone.test']);
        auth()->logout();
        $this->register(['email' => 'two@zooneone.test']);
        $other = SellerAccount::query()->whereHas('owner', fn ($q) => $q->where('email', 'one@zooneone.test'))->sole();
        $this->giveAccountVerifiedKyc($other);
        app(DecideSellerAccountAction::class)->approve($other, $this->anAdmin());
        $theirs = app(CreateStoreAction::class)->handle($other, StoreData::fromArray([
            'business_type' => 'product', 'category_id' => $this->registrationCategory->id, 'store_name' => 'Theirs',
            'phone' => '9876543210', 'address_line' => '1 Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
        ]));

        $this->get(route('seller.stores.show', ['id' => $theirs->id]))->assertNotFound();
        $this->assertFalse(app(CurrentStore::class)->select((int) $theirs->id));
    }

    private function giveAccountVerifiedKyc(SellerAccount $account): void
    {
        foreach (SellerDocumentType::required() as $type) {
            $account->documents()->create([
                'type' => $type->value, 'original_name' => $type->value.'.pdf', 'path' => 'kyc/'.$type->value.'.pdf',
                'mime' => 'application/pdf', 'size_bytes' => 10,
            ])->forceFill(['verified_at' => now()])->save();
        }
    }

    private function anAdmin(): User
    {
        return User::query()->firstOrCreate(['email' => 'reg-admin@zooneone.test'], [
            'name' => 'Reg Admin', 'password' => 'password', 'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }
}
