<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Approval\ApproveProductAction;
use App\Actions\Catalog\Approval\RejectProductAction;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Enums\ItemStatus;
use App\Exceptions\ApprovalBlockedException;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ReviewVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalList;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalReview;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * A new product waits for ZooneOne: what the seller sees, the admin's list and
 * review page, the two decisions, and who may not take them.
 *
 *   php artisan test --filter=ProductApprovalSmokeTest
 */
final class ProductApprovalSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSubcategories, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('product-approval');
    }

    private function waiting(string $name = 'Paneer tikka'): Item
    {
        return app(PublishOwnItemAction::class)->handle($this->makeDraftItem($name), $this->owner)->refresh();
    }

    private function version(Item $item): string
    {
        return app(ReviewVersion::class)->of($item->refresh());
    }

    public function test_a_new_product_is_hidden_until_an_admin_approves_it(): void
    {
        $item = $this->waiting();
        $this->assertSame(ItemStatus::PendingReview, $item->status);
        $this->assertFalse($item->isSellable());
        $this->get(route('customer.item', ['id' => $item->id]))->assertNotFound();

        $this->actingAs($this->marketplaceAdmin)->get(route('admin.product-approval.index'))->assertOk()->assertSee('Paneer tikka');
        Livewire::test(ProductApprovalReview::class, ['id' => $item->id])
            ->assertSee('New product')->assertSee('Approve')->assertSee('Reject')
            ->call('approve')->assertRedirect(route('admin.product-approval.index'));

        $this->assertSame(ItemStatus::Published, $item->refresh()->status);
        $this->assertTrue($item->isSellable());
        $this->assertSame(0, app(ProductApprovalRepositoryContract::class)->waitingCount());
    }

    public function test_rejecting_needs_a_reason_the_seller_then_reads(): void
    {
        $item = $this->waiting();
        $next = $this->waiting('Malai tikka');

        Livewire::actingAs($this->marketplaceAdmin)->test(ProductApprovalReview::class, ['id' => $item->id])
            ->set('reason', ' no ')->call('reject')
            ->assertHasErrors(['reason' => 'min'])->assertDispatched('crud-focus-invalid', field: 'reason')
            ->set('reason', 'The photo shows <b>another</b> dish.')->call('reject')
            ->assertHasNoErrors()->assertRedirect(route('admin.product-approval.show', ['id' => $next->id]));

        $this->assertSame(ItemStatus::Rejected, $item->refresh()->status);

        Livewire::actingAs($this->owner)->test(ItemList::class)->assertSee('The photo shows <b>another</b> dish.');
        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->assertSee('ZooneOne rejected this product')
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.stock_qty', '4')->call('submit')->assertHasNoErrors();

        $this->assertSame(ItemStatus::PendingReview, $item->refresh()->status, 'Saving again sends it again.');
    }

    public function test_the_list_opens_on_the_longest_waiting_first(): void
    {
        $new = $this->waiting('Newer');
        $old = $this->waiting('Older');
        $old->forceFill(['approval_requested_at' => now()->subDay()])->save();
        $this->makePublishedItem('Live already');

        $rows = Livewire::actingAs($this->marketplaceAdmin)->test(ProductApprovalList::class)->viewData('rows');

        $this->assertSame([(int) $old->id, (int) $new->id], $rows->pluck('id')->map(fn ($id): int => (int) $id)->all());
    }

    public function test_only_an_admin_decides(): void
    {
        $item = $this->waiting();
        $version = $this->version($item);

        $this->actingAs($this->owner)->get(route('admin.product-approval.show', ['id' => $item->id]))->assertStatus(403);

        foreach ([$this->owner, $this->customer] as $user) {
            foreach ([
                fn () => app(ApproveProductAction::class)->handle((int) $item->id, $version, $user),
                fn () => app(RejectProductAction::class)->handle((int) $item->id, $version, 'Not good enough', $user),
            ] as $decide) {
                try {
                    $decide();
                    $this->fail('Only an admin decides.');
                } catch (ApprovalBlockedException) {
                    $this->assertSame(ItemStatus::PendingReview, $item->refresh()->status);
                }
            }
        }
    }

    public function test_a_second_decision_and_a_product_changed_meanwhile_are_refused(): void
    {
        $item = $this->waiting();
        $page = Livewire::actingAs($this->marketplaceAdmin)->test(ProductApprovalReview::class, ['id' => $item->id]);

        $item->forceFill(['name' => 'Something else'])->save();
        $page->call('approve')->assertNoRedirect()->assertSeeHtml('data-decision-problem');
        $this->assertSame(ItemStatus::PendingReview, $item->refresh()->status);

        // Read again, it can be approved. A second admin is told it is decided.
        $version = $this->version($item);
        $page->call('approve')->assertRedirect();
        $this->assertSame(ItemStatus::Published, $item->refresh()->status);

        $this->expectException(ApprovalBlockedException::class);
        app(RejectProductAction::class)->handle((int) $item->id, $version, 'Too late for this', $this->marketplaceAdmin);
    }

    /** Neither the status nor another row can be reached from the seller's form. */
    public function test_a_crafted_request_cannot_publish(): void
    {
        $item = $this->waiting();
        $form = Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $item->id])
            ->set('form.category_id', (string) $this->ownCategory($this->category)->id)
            ->set('form.status', 'published')->set('form.stock_qty', '4')
            ->call('submit');
        $this->assertSame(ItemStatus::PendingReview, $item->refresh()->status);

        $this->expectExceptionMessageMatches('/locked/i');
        $form->set('itemId', $this->makePublishedItem('Other')->id);
    }
}
