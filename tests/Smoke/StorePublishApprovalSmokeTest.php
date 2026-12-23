<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Seller\DecideStorePublishAction;
use App\Actions\Seller\PublishStoreAction;
use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Enums\SellerEvent;
use App\Enums\SellerStatus;
use App\Enums\StorePublishState;
use App\Exceptions\StorePublishBlockedException;
use App\Models\BusinessSetting;
use App\Models\SellerAccountEvent;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Modules\Admin\Navigation\AdminMenuBadges;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Seller\Store\Livewire\StoreView;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/**
 * Owner, 23-12-2026: the first time a store is published, ZooneOne approves it.
 *
 *   php artisan test --testsuite=Smoke --filter=StorePublishApprovalSmokeTest
 */
final class StorePublishApprovalSmokeTest extends TestCase
{
    use BuildsAnOrder, RefreshDatabase;

    private const WAITING = 'Waiting for ZooneOne approval';

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('publish-approval');
        $this->store->forceFill(['is_published' => false])->save();
        BusinessSetting::query()->updateOrCreate(['id' => 1], [...BusinessSetting::DEFAULTS, 'min_listings_to_publish' => 1]);
        app(BusinessSettingRepositoryContract::class)->forget();
        $this->makePublishedItem();
    }

    public function test_publishing_sends_one_request_and_the_store_stays_hidden(): void
    {
        $page = Livewire::actingAs($this->owner)->test(StoreView::class, ['id' => $this->store->id])
            ->assertSee('ZooneOne approves a new store before customers see it.')
            ->call('publish')
            ->assertSee(self::WAITING)
            ->assertDontSee('Publish Store</button>', false);

        $this->assertHidden();
        $sent = $this->store->publish_requested_at;
        $this->assertNotNull($sent);

        $this->travel(5)->minutes();
        $page->call('publish');
        $this->assertTrue($sent->equalTo($this->store->refresh()->publish_requested_at), 'No second request while one waits.');
        $this->assertSame(1, $this->events(SellerEvent::StorePublishRequested));

        $this->actingAs($this->owner)->get(route('seller.stores.index'))->assertOk()->assertSee('Waiting to publish');
    }

    public function test_an_admin_finds_the_waiting_store_and_approving_makes_it_live(): void
    {
        $this->request();

        $this->assertSame('1', app(AdminMenuBadges::class)->storePublishBadge());
        $this->actingAs($this->marketplaceAdmin);
        $rival = $this->makeRivalStore('publish-approval');
        Livewire::test(SellerList::class)->assertSee('data-publish-waiting', false)->assertSee($rival->store_name)
            ->set('filters.publish', 'waiting')->assertSee($this->store->store_name)->assertDontSee($rival->store_name);

        $this->get(route('admin.seller.review', ['id' => $this->store->id]))->assertOk()->assertSee('Approve and publish');
        $this->review()->call('approvePublish');

        $this->assertTrue($this->store->refresh()->is_published);
        $this->assertNotNull($this->store->publish_approved_at);
        $this->assertNull($this->store->publish_requested_at);
        $this->assertNotNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
        $this->assertSame(1, $this->events(SellerEvent::StorePublishApproved));
        $this->assertNull(app(AdminMenuBadges::class)->storePublishBadge());
        $this->get(route('admin.seller.review', ['id' => $this->store->id]))->assertOk()->assertDontSee('Approve and publish');
    }

    public function test_rejecting_needs_a_reason_which_the_seller_reads_and_may_ask_again(): void
    {
        $this->request();

        $this->actingAs($this->marketplaceAdmin);
        $this->review()->call('askRejectPublish')->call('rejectPublish')
            ->assertHasErrors(['publishReason' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'publishReason')
            ->set('publishReason', 'bad')->call('rejectPublish')->assertHasErrors(['publishReason' => 'min'])
            ->set('publishReason', 'The shop photo is missing.')->call('rejectPublish')->assertHasNoErrors();

        $this->assertHidden();
        $this->assertSame(StorePublishState::Rejected, $this->store->publishState());
        $this->assertSame('The shop photo is missing.', SellerAccountEvent::query()->where('event', SellerEvent::StorePublishRejected->value)->sole()->reason);

        Livewire::actingAs($this->owner)->test(StoreView::class, ['id' => $this->store->id])
            ->assertSee('The shop photo is missing.')
            ->call('publish')
            ->assertSee(self::WAITING)->assertDontSee('The shop photo is missing.');
        $this->assertHidden();
        $this->assertSame(2, $this->events(SellerEvent::StorePublishRequested));
    }

    public function test_approval_is_refused_when_a_condition_was_lost_meanwhile(): void
    {
        $this->request();
        $this->store->forceFill(['status' => SellerStatus::Suspended->value])->save();
        $this->actingAs($this->marketplaceAdmin);
        $this->review()->call('approvePublish');
        $this->assertStringContainsString('the store is suspended', (string) session('error'));

        $this->store->refresh()->forceFill(['status' => SellerStatus::Approved->value])->save();
        $this->planWithoutASubscription();
        $this->review()->call('approvePublish');
        $this->assertStringContainsString('no running subscription', (string) session('error'));

        $this->assertHidden();
        $this->assertTrue($this->store->awaitsPublishApproval(), 'The request still waits.');
        $this->assertSame(0, $this->events(SellerEvent::StorePublishApproved));
    }

    public function test_a_store_approved_once_is_published_again_without_approval(): void
    {
        $this->request();
        $this->decide()->approve((int) $this->store->id, $this->sentAt(), $this->marketplaceAdmin);

        Livewire::actingAs($this->owner)->test(StoreView::class, ['id' => $this->store->id])
            ->call('unpublish')->assertDontSee('ZooneOne approves a new store')
            ->call('publish')->assertSee('Your store is published and visible to customers.');

        $this->assertTrue($this->store->refresh()->is_published);
        $this->assertSame(1, $this->events(SellerEvent::StorePublishRequested));
    }

    public function test_only_an_admin_decides(): void
    {
        $this->request();

        foreach ([
            fn () => $this->decide()->approve((int) $this->store->id, $this->sentAt(), $this->owner),
            fn () => $this->decide()->reject((int) $this->store->id, $this->sentAt(), 'Not good enough', $this->owner),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('A seller decided on a publish request.');
            } catch (StorePublishBlockedException $e) {
                $this->assertStringContainsString('Only ZooneOne', $e->getMessage());
            }
        }

        $this->actingAs($this->owner)->get(route('admin.seller.review', ['id' => $this->store->id]))->assertForbidden();
        $this->assertHidden();
    }

    public function test_another_sellers_store_is_refused_and_the_columns_cannot_be_filled(): void
    {
        $rival = $this->makeRivalStore('publish-approval');

        try {
            app(PublishStoreAction::class)->publish($this->store, $rival->owner);
            $this->fail('Another seller sent the request.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('That store is not yours.', $e->getMessage());
        }

        $this->store->refresh()->fill(['is_published' => true, 'publish_approved_at' => now(), 'publish_requested_at' => now()]);
        $this->assertFalse($this->store->isDirty());
        $this->assertHidden();
    }

    public function test_the_second_decision_and_an_old_page_change_nothing(): void
    {
        $this->request();
        $first = $this->sentAt();
        $this->actingAs($this->marketplaceAdmin);
        $old = $this->review();

        $this->decide()->reject((int) $this->store->id, $first, 'Add a shop photo', $this->marketplaceAdmin);
        $old->call('approvePublish');
        $this->assertStringContainsString('already decided', (string) session('error'));

        $this->travel(5)->minutes();
        $this->request();
        $old->call('approvePublish');
        $this->assertStringContainsString('sent a new publish request', (string) session('error'));

        $this->assertHidden();
        $this->assertTrue($this->store->awaitsPublishApproval());
    }

    public function test_an_admin_publishing_directly_counts_as_approval(): void
    {
        app(PublishStoreAction::class)->publish($this->store, $this->marketplaceAdmin);

        $this->assertTrue($this->store->refresh()->is_published);
        $this->assertTrue($this->store->isApprovedToPublish());
    }

    public function test_the_migration_counts_stores_published_now_or_before_as_approved(): void
    {
        $before = $this->store;
        app(PublishStoreAction::class)->publish($before, $this->marketplaceAdmin);
        app(PublishStoreAction::class)->unpublish($before->refresh(), $this->owner);
        $live = $this->makeRivalStore('publish-live');
        $live->forceFill(['is_published' => true])->save();
        $never = $live->replicate();
        $never->forceFill(['slug' => 'never-published', 'is_published' => false])->save();

        $migration = require database_path('migrations/2026_12_23_200001_add_publish_approval_to_sellers.php');
        $migration->down();
        $migration->up();

        $this->assertTrue($before->fresh()->isApprovedToPublish());
        $this->assertFalse($before->fresh()->is_published);
        $this->assertTrue($live->fresh()->isApprovedToPublish());
        $this->assertTrue($live->fresh()->is_published, 'Nobody goes offline.');
        $this->assertFalse($never->fresh()->isApprovedToPublish());
        $this->assertNull($never->fresh()->publish_requested_at);
    }

    /** ZooneOne offers a plan and the store has none running. */
    private function planWithoutASubscription(): void
    {
        app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => 'Starter', 'price_rupees' => '499', 'duration_months' => 1, 'is_active' => true,
        ]));
    }

    private function request(): void
    {
        app(PublishStoreAction::class)->publish($this->store->refresh(), $this->owner);
        $this->store->refresh();
    }

    private function sentAt(): ?int
    {
        return $this->store->refresh()->publish_requested_at?->getTimestamp();
    }

    private function decide(): DecideStorePublishAction
    {
        return app(DecideStorePublishAction::class);
    }

    private function review()
    {
        return Livewire::test(SellerReview::class, ['id' => $this->store->id]);
    }

    private function events(SellerEvent $event): int
    {
        return SellerAccountEvent::query()->where('seller_id', $this->store->id)->where('event', $event->value)->count();
    }

    private function assertHidden(): void
    {
        $this->assertFalse($this->store->refresh()->is_published);
        $this->assertNull(app(SellerRepositoryContract::class)->findPubliclyListed((int) $this->store->id));
    }
}
