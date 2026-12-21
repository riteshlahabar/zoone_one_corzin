<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Catalog\Approval\RejectProductAction;
use App\Actions\Catalog\DeleteOwnListingAction;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Enums\AttributeInputType;
use App\Enums\ItemChangeStatus;
use App\Enums\ItemStatus;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Support\Approval\ReviewVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalReview;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\MakesSubcategories;
use Tests\TestCase;

/**
 * Editing a product customers already see: the old version stays live until
 * ZooneOne approves, price and stock change at once, and photo files are kept
 * and cleaned up with the change they belong to.
 *
 *   php artisan test --filter=ApprovedProductChangeSmokeTest
 */
final class ApprovedProductChangeSmokeTest extends TestCase
{
    use BuildsASellerCatalog, MakesSubcategories, RefreshDatabase;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->buildOrderFixture('approved-change');
        $this->item = $this->makePublishedItem('Basmati rice', '200');
        $this->item->forceFill(['stock_qty' => 10])->save();
        app(SaveItemPhotosAction::class)->handle($this->item, [$this->jpg('one.jpg')]);
        $this->item->refresh();
    }

    private function jpg(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 60, 60);
    }

    private function form(): mixed
    {
        return Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $this->item->id]);
    }

    private function reject(string $reason = 'The new name is misleading.'): void
    {
        app(RejectProductAction::class)->handle(
            (int) $this->item->id, app(ReviewVersion::class)->of($this->item->refresh()), $reason, $this->marketplaceAdmin,
        );
    }

    public function test_the_old_version_stays_live_until_the_change_is_approved(): void
    {
        $this->form()->assertSee('Changes to the name, photos or details go to ZooneOne for approval.')
            ->set('form.name', 'Old basmati rice')->call('submit')->assertHasNoErrors();

        $this->item->refresh();
        $this->assertSame('Basmati rice', $this->item->name);
        $this->assertTrue($this->item->isSellable());
        $this->assertSame(ItemChangeStatus::Pending, ItemChangeRequest::query()->sole()->status);
        Livewire::actingAs($this->owner)->test(ItemList::class)->assertSee('Published · Change waiting');
        $this->form()->assertSet('form.name', 'Old basmati rice')->assertSeeHtml('data-change-waiting');

        Livewire::actingAs($this->marketplaceAdmin)->test(ProductApprovalReview::class, ['id' => $this->item->id])
            ->assertSee('Changed after approval')->assertSee('What changes')
            ->assertSee('Basmati rice')->assertSee('Old basmati rice')
            ->call('approve')->assertRedirect();

        $this->assertSame('Old basmati rice', $this->item->refresh()->name);
        $this->assertSame('basmati-rice', $this->item->slug);
        $this->assertSame(0, ItemChangeRequest::query()->count());
    }

    public function test_price_and_stock_change_at_once_and_are_not_overwritten_by_the_approval(): void
    {
        $this->form()->set('form.name', 'Old basmati rice')->set('form.price_rupees', '210')->call('submit')->assertHasNoErrors();
        $this->assertSame(21000, (int) $this->item->refresh()->price_paise, 'The price half of the save is live.');
        $this->assertSame('Basmati rice', $this->item->name);

        // While the name waits, only price and stock: the change stays as it is.
        $this->form()->set('form.price_rupees', '230')->set('form.stock_qty', '4')->call('submit')->assertHasNoErrors();

        $this->approveProduct($this->item);
        $this->item->refresh();
        $this->assertSame(['Old basmati rice', 23000, 4], [$this->item->name, (int) $this->item->price_paise, $this->item->stock_qty]);
    }

    public function test_saving_without_a_real_change_sends_nothing(): void
    {
        $this->form()->set('form.name', ' Basmati rice ')->call('submit')->assertHasNoErrors();

        $this->assertSame(0, ItemChangeRequest::query()->count());
        $this->assertStringContainsString('Nothing was changed', (string) session('success'));
    }

    public function test_a_rejected_change_leaves_the_product_live_and_can_be_corrected(): void
    {
        $this->form()->set('form.name', 'Best rice in India')->call('submit');
        $this->reject();

        $this->assertSame([ItemStatus::Published, 'Basmati rice'], [$this->item->refresh()->status, $this->item->name]);
        $this->form()->assertSee('The new name is misleading.')->assertSet('form.name', 'Best rice in India')
            ->set('form.name', 'Aged basmati rice')->call('submit')->assertHasNoErrors();

        $request = ItemChangeRequest::query()->sole();
        $this->assertSame([ItemChangeStatus::Pending, null], [$request->status, $request->reason]);
        $this->assertSame('Aged basmati rice', $request->proposed['fields']['name']);
    }

    public function test_photos_wait_with_the_change_and_are_cleaned_up_with_it(): void
    {
        $old = (string) $this->item->image_path;
        $form = $this->form();
        $form->call('removePhoto', $form->get('photoOrder')[0])->set('incomingPhotos', [$this->jpg('two.jpg')])
            ->call('submit')->assertHasNoErrors();

        [$new] = ItemChangeRequest::query()->sole()->change()->photoPaths();
        $this->assertSame($old, $this->item->refresh()->image_path);
        Storage::disk('public')->assertExists([$old, $new]);

        // Refused: both stay, so the seller can correct it. Discarded: the new file goes.
        $this->reject('Take a clearer photo.');
        Storage::disk('public')->assertExists([$old, $new]);
        $this->form()->call('cancelChange');
        Storage::disk('public')->assertMissing($new)->assertExists($old);

        // Sent again and approved: the replaced photo goes.
        $form = $this->form();
        $form->call('removePhoto', $form->get('photoOrder')[0])->set('incomingPhotos', [$this->jpg('three.jpg')])->call('submit');
        $this->approveProduct($this->item);
        $live = (string) $this->item->refresh()->image_path;
        Storage::disk('public')->assertMissing($old)->assertExists($live);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_deleting_the_product_removes_its_change_and_files(): void
    {
        $this->form()->set('incomingPhotos', [$this->jpg('two.jpg')])->call('submit')->assertHasNoErrors();
        app(DeleteOwnListingAction::class)->handle($this->item->refresh());

        $this->assertSame(0, ItemChangeRequest::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_new_variation_waits_while_a_price_change_and_a_removal_do_not(): void
    {
        $size = CatalogAttribute::query()->create([
            'category_id' => $this->category->id, 'name' => 'Pack', 'input_type' => AttributeInputType::Dropdown,
            'is_required' => false, 'is_variation' => true, 'sort_order' => 0,
        ]);
        $small = $size->options()->create(['value' => 'Small', 'sort_order' => 0]);
        $large = $size->options()->create(['value' => 'Large', 'sort_order' => 1]);
        $this->item->forceFill(['product_type' => 'variable'])->save();
        $card = Livewire::actingAs($this->owner)->test(ItemVariants::class, ['itemId' => $this->item->id]);
        $add = fn ($option, string $price) => $card->call('add')->set("variant.options.{$size->id}", (string) $option->id)
            ->set('variant.price_rupees', $price)->set('variant.stock_qty', '5')->call('save')->assertHasNoErrors();

        $add($small, '90');
        $this->assertSame(0, $this->item->variants()->count());
        $this->approveProduct($this->item);
        $variant = $this->item->variants()->sole();
        $this->assertSame([9000, 'Small'], [(int) $variant->price_paise, $variant->unit_label]);

        $card->call('edit', $variant->id)->set('variant.price_rupees', '95')->call('save')->assertHasNoErrors();
        $this->assertSame(9500, (int) $variant->refresh()->price_paise);
        $this->assertSame(0, ItemChangeRequest::query()->count());

        $add($large, '150');
        $key = ItemChangeRequest::query()->sole()->change()->newVariants[0]['key'];
        $card->call('removeWaiting', $key);
        $this->assertSame(0, ItemChangeRequest::query()->count());

        $card->call('delete', $variant->id);
        $this->assertSame(0, $this->item->variants()->count());
    }

    /** IDOR: another store can neither open nor withdraw this product's change. */
    public function test_another_stores_change_is_unreachable(): void
    {
        $theirs = $this->makeRivalItem($this->makeRivalStore('approved-change'));

        Livewire::actingAs($this->owner)->test(ItemForm::class, ['id' => $theirs->id])->assertNotFound();
        $this->expectExceptionMessageMatches('/locked/i');
        $this->form()->set('itemId', $theirs->id)->call('cancelChange');
    }
}
