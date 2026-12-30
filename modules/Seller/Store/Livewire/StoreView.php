<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\PublishStoreAction;
use App\Actions\Seller\StoreFssaiAction;
use App\Actions\Seller\UpdateStoreCategoriesAction;
use App\Enums\RevenueModel;
use App\Exceptions\PictureRefusedException;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Pictures\DocumentStore;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Rules\DocumentSize;
use App\Rules\ProcessablePicture;
use App\Support\SubscriptionGate;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Seller\Shell\StoreWords;

/**
 * Store Management → View (requirements 8, 9, 11, 12, 13): the store's
 * details, business type, categories, address, listings against the admin's
 * minimum with a progress bar and the message for what is missing, the
 * commission (read-only), the subscription where plans apply, and Publish
 * Store / Unpublish Store. The button is disabled below the minimum, and
 * PublishStoreAction checks everything again on the backend. The first time,
 * Publish sends the store to ZooneOne, and the page says it is waiting.
 */
#[Layout('cuba.layouts.master')]
final class StoreView extends Component
{
    use Concerns\ManagesOwnStores;
    use WithGuardedUploads;

    private const FSSAI_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    #[Locked]
    public int $storeId;

    /** Shown when publishing stopped only for want of a subscription. */
    public bool $needsPlan = false;

    /** Result of the last action, shown on this screen (a flash would only show on the next page). */
    public ?string $notice = null;

    public string $noticeTone = 'success';

    private function say(string $tone, string $message): void
    {
        $this->noticeTone = $tone;
        $this->notice = $message;
    }

    public string $fssaiNumber = '';

    /** @var TemporaryUploadedFile|null */
    public $fssaiFile = null;

    /** Answer 8: refused while the category still has listings. */
    public function removeCategory(int $categoryId): void
    {
        try {
            app(UpdateStoreCategoriesAction::class)->remove($this->ownStore($this->storeId), $categoryId, auth()->user());
            $this->say('success', 'Category removed from this store.');
        } catch (InvalidArgumentException $e) {
            $this->say('error', $e->getMessage());
        }
    }

    protected function uploadLimits(): array
    {
        return ['fssaiFile' => self::FSSAI_MAX_KILOBYTES];
    }

    protected function uploadLimitText(int $kilobytes): string
    {
        return DocumentStore::LIMIT_TEXT;
    }

    /** Requirements 5.6–5.7: optional FSSAI details for a food store. */
    public function submitFssai(): void
    {
        $this->validate(
            ['fssaiNumber' => ['nullable', 'regex:/^[0-9]{14}$/'], 'fssaiFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', new DocumentSize, new ProcessablePicture(PicturePurpose::Document)]],
            ['fssaiNumber.regex' => 'An FSSAI licence number is 14 digits.', 'fssaiFile.mimes' => 'Upload a PDF, JPG or PNG file.'],
        );

        try {
            app(StoreFssaiAction::class)->submit($this->ownStore($this->storeId), $this->fssaiNumber, $this->fssaiFile);
            $this->say('success', 'FSSAI details sent. ZooneOne will review them; publishing does not wait for this.');
            $this->reset('fssaiNumber', 'fssaiFile');
        } catch (PictureRefusedException $e) {
            $this->addError('fssaiFile', $e->getMessage());
        } catch (InvalidArgumentException|\RuntimeException $e) {
            $this->addError('fssaiNumber', $e->getMessage());
        }
    }

    public function mount(int $id): void
    {
        $this->storeId = (int) $this->ownStore($id)->id;
    }

    public function publish(): void
    {
        $this->needsPlan = false;

        try {
            $store = app(PublishStoreAction::class)->publish($this->ownStore($this->storeId), auth()->user());
            $this->say('success', $store->is_published
                ? 'Your store is published and visible to customers.'
                : 'Your store is sent to ZooneOne for approval. Customers will see it once it is approved.');
        } catch (InvalidArgumentException $e) {
            $this->needsPlan = $e->getCode() === PublishStoreAction::NEEDS_PLAN;
            $this->say('error', $e->getMessage());
        }
    }

    public function unpublish(): void
    {
        $store = $this->ownStore($this->storeId);
        app(PublishStoreAction::class)->unpublish($store, auth()->user());
        $items = $store->businessType()?->itemKind() === null ? StoreWords::for($store)->nouns() : 'items';
        $this->say('success', "Your store is unpublished. Customers no longer see it or its {$items}; nothing was deleted.");
    }

    public function render(): View
    {
        $store = $this->ownStore($this->storeId);
        $facts = $this->storeFacts($store);
        $gate = app(SubscriptionGate::class);
        $subscriptions = app(SubscriptionRepositoryContract::class);

        return view('seller-store::stores.view', [
            'store' => $store,
            ...$facts,
            'plansApply' => $gate->enforced(),
            'running' => $subscriptions->runningFor((int) $store->id),
            'categoryRows' => $this->categoryRows($store),
            'fssaiDoc' => $store->fssaiDocument,
            'revenueModel' => ($store->revenue_model ?? RevenueModel::SubscriptionCommission)->label(),
            'plans' => $this->needsPlan ? $subscriptions->activePlans($store->category_id === null ? null : (int) $store->category_id, false) : collect(),
        ])->layoutData([
            'pageTitle' => $store->store_name,
            'breadcrumbs' => [['label' => 'Store Management'], ['label' => 'All stores', 'route' => 'seller.stores.index'], ['label' => $store->store_name]],
        ]);
    }

    /** @return list<array{id: int, name: string, main: bool, subcategories: list<string>, listings: int}> */
    private function categoryRows(Seller $store): array
    {
        $catalog = app(CatalogRepositoryContract::class);

        return Category::query()->whereIn('id', $store->marketplaceCategoryIds())->ordered()->get()
            ->sortBy(fn ($c) => (int) $c->id === (int) $store->category_id ? 0 : 1)
            ->map(fn ($c): array => [
                'id' => (int) $c->id,
                'name' => (string) $c->name,
                'main' => (int) $c->id === (int) $store->category_id,
                'subcategories' => array_values($catalog->subcategoryOptions((int) $c->id)),
                'listings' => Item::query()->where('seller_id', $store->id)->whereHas('category', fn ($q) => $q->where('id', $c->id)->orWhere('parent_id', $c->id))->count(),
            ])->values()->all();
    }
}
