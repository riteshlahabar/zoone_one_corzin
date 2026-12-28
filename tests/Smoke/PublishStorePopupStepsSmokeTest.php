<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Actions\Seller\DeleteSellerDocumentAction;
use App\Actions\Seller\StoreSellerDocumentAction;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Enums\BusinessType;
use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Models\BusinessSetting;
use App\Models\Item;
use App\Models\SellerAccountEvent;
use App\Models\SellerSubscription;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Subscription\Livewire\PublishStorePopup;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\Smoke\Concerns\MakesPlanCoupons;
use Tests\TestCase;

/**
 * The "Now publish your store" popup itself: publishing from it, and the step it
 * shows instead while something is missing.
 *
 *   php artisan test --testsuite=Smoke --filter=PublishStorePopupStepsSmokeTest
 */
final class PublishStorePopupStepsSmokeTest extends TestCase
{
    use BuildsAnOrder, MakesPlanCoupons, RefreshDatabase;

    private const PUBLISH = 'wire:click="publish"';

    private const STEP = 'wire:click="openStep"';

    private SellerSubscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('publish-steps');
        $this->store->forceFill(['is_published' => false])->save();
        $this->subscription = app(ManageStoreSubscriptionAction::class)->assign($this->store, $this->plan(), 'UTR-1', $this->marketplaceAdmin);
        $this->minimum(1);
        $this->actingAs($this->owner);
    }

    public function test_a_new_store_is_sent_to_zooneone_once(): void
    {
        $this->makePublishedItem();
        $popup = $this->open()->assertSee('ZooneOne approves a new store before customers see it.')
            ->assertSee(self::PUBLISH, false)->assertDontSee(self::STEP, false);

        $popup->call('publish')->assertSee('is sent to ZooneOne for approval')->assertDontSee(self::PUBLISH, false)
            ->assertDispatched('store-publish-sent');
        $this->assertFalse($this->store->refresh()->is_published);
        $sent = $this->store->publish_requested_at;

        // The second half of a double click.
        $this->travel(1)->minutes();
        $popup->call('publish')->assertSee('is sent to ZooneOne for approval');
        $this->assertTrue($sent->equalTo($this->store->refresh()->publish_requested_at));
        $this->assertSame(1, SellerAccountEvent::query()->where('event', SellerEvent::StorePublishRequested->value)->count());

        $popup->call('later')->assertDontSee('data-publish-popup', false);
        $this->get(route('seller.subscription.index'))->assertOk()->assertDontSee('data-publish-next', false);
    }

    public function test_a_store_approved_before_is_visible_at_once(): void
    {
        $this->makePublishedItem();
        $this->store->forceFill(['publish_approved_at' => now()->subMonth()])->save();

        $this->open()->assertDontSee('ZooneOne approves a new store')
            ->call('publish')->assertSee('is published and visible to customers.');

        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
    }

    /** @return array<string, array{BusinessType, string, string, string}> */
    public static function types(): array
    {
        return [
            'product' => [BusinessType::Product, 'Add 3 more products to publish.', 'Add product', 'seller.item.create'],
            'food' => [BusinessType::Food, 'Add 3 more dishes to publish.', 'Add dish', 'seller.item.create'],
            'service' => [BusinessType::Service, 'Add 3 more services to publish.', 'Add service', 'seller.service.create'],
            'lodging' => [BusinessType::Lodging, 'Add 3 more rooms to publish.', 'Add room', 'seller.lodging.types.create'],
        ];
    }

    #[DataProvider('types')]
    public function test_missing_listings_are_asked_for_in_the_stores_own_words(BusinessType $type, string $message, string $button, string $route): void
    {
        $this->marketplaceCategory->forceFill(['business_type' => $type->value])->save();
        $this->minimum(3);

        $this->open()->assertSee($message)->assertSee($button)->assertDontSee(self::PUBLISH, false)
            ->call('openStep')->assertRedirect(route($route));
    }

    public function test_products_waiting_for_approval_change_the_step(): void
    {
        $this->minimum(3);
        $this->waitingProduct('One');
        $this->waitingProduct('Two');
        $this->open()->assertSee("Add 3 more products to publish. 2 products are waiting for ZooneOne's approval and will count once approved.")
            ->assertSee(self::STEP, false);

        // Enough of them are waiting: adding more is not the step.
        $this->waitingProduct('Three');
        $this->open()->assertSee("3 products are waiting for ZooneOne's approval and will count once approved. You can publish your store then.")
            ->assertDontSee(self::STEP, false)->assertDontSee(self::PUBLISH, false)
            ->call('openStep')->assertNoRedirect();
    }

    public function test_kyc_asks_for_a_missing_paper_and_only_tells_of_a_review(): void
    {
        Storage::fake('local');
        $this->makePublishedItem();
        $account = $this->store->account->fresh();

        app(StoreSellerDocumentAction::class)->handle($account, SellerDocumentType::PanCardFront,
            UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\n%%EOF\n"), $this->owner);
        $this->open()->assertSee('Your KYC documents are under review.')
            ->assertDontSee(self::STEP, false)->assertDontSee(self::PUBLISH, false);

        app(DeleteSellerDocumentAction::class)->handle($account, SellerDocumentType::PanCardFront, $this->owner);
        $this->open()->assertSee('Complete your KYC verification to publish your store.')->assertSee('Complete KYC')
            ->call('openStep')->assertRedirect(route('seller.kyc'));
    }

    public function test_what_changed_while_it_was_open_is_told_in_the_popup(): void
    {
        $item = $this->makePublishedItem();
        $popup = $this->open()->assertSee(self::PUBLISH, false);
        $item->forceFill(['is_stock_blocked' => true])->save();

        $popup->call('publish')->assertSee('Add 1 more product to unlock publishing')
            ->assertSee(self::STEP, false)->assertDontSee(self::PUBLISH, false);

        $item->forceFill(['is_stock_blocked' => false])->save();
        $popup->call('openStep')->assertNoRedirect()->assertSee(self::PUBLISH, false);

        $this->subscription->forceFill(['ends_at' => now()->subMinute()])->save();
        $popup->call('publish')->assertSee('Choose a subscription plan for this store to publish it.')->assertSee('Choose a plan')
            ->assertDontSee('Your plan is active!')
            ->call('openStep')->assertRedirect(route('seller.subscription.index'));

        $this->assertNull($this->store->refresh()->publish_requested_at);
        $this->assertFalse($this->store->is_published);
    }

    private function open(): Testable
    {
        return Livewire::test(PublishStorePopup::class, ['storeId' => (int) $this->store->id])
            ->dispatch('publish-store-open')->assertSee('data-publish-popup', false);
    }

    private function minimum(int $listings): void
    {
        BusinessSetting::query()->updateOrCreate(['id' => 1], [...BusinessSetting::DEFAULTS, 'min_listings_to_publish' => $listings]);
        app(BusinessSettingRepositoryContract::class)->forget();
    }

    private function waitingProduct(string $name): Item
    {
        return app(PublishOwnItemAction::class)->handle(app(UpsertItemAction::class)->handle(ItemData::fromArray([
            'seller_id' => $this->store->id, 'category_id' => $this->category->id, 'name' => $name, 'unit_label' => '1 kg', 'price_rupees' => '200',
        ])), $this->owner);
    }
}
