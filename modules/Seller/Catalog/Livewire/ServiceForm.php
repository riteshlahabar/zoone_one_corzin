<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Booking\Data\ServiceDetailsData;
use App\Actions\Booking\SaveServiceDetailsAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemKind;
use App\Enums\ServicePriceType;
use App\Exceptions\BookingBlockedException;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\ItemSlug;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemAttributes;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Catalog\Livewire\Concerns\LoadsOwnCatalogItem;
use Modules\Seller\Catalog\Livewire\Concerns\PicksSubcategory;
use Modules\Seller\Catalog\Livewire\Concerns\ReturnsToList;
use Modules\Seller\Catalog\Livewire\Concerns\ShowsWhatYouReceive;
use Modules\Seller\Catalog\Livewire\Concerns\ValidatesServiceForm;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

/**
 * Add or edit one of a Services or Both store's services. A service is a catalog
 * item with no stock, so it gets its own fields: duration, where the job is
 * done and a visit fee. Its packages are managed below the form on Edit.
 *
 * The {id} loads through findOwnedService(), scoped to the signed-in store,
 * so another store's service, or a package row, is a 404.
 */
#[Layout('cuba.layouts.master')]
final class ServiceForm extends ResourceForm
{
    use HandlesItemAttributes, HandlesItemPhotos;
    use LoadsOwnCatalogItem, PicksSubcategory, ReturnsToList, SavesPicturesWithRecord, ShowsWhatYouReceive, StaysOnItsStore, UsesStoreWords, ValidatesServiceForm;

    #[Locked]
    public ?int $itemId = null;

    public function mount(?int $id = null): void
    {
        $this->refuseStoreWithoutItems();

        // A Product store adds products on their own form.
        if ($id === null && ! $this->storeSells(ItemKind::Service)) {
            $this->redirectRoute('seller.item.create', navigate: true);

            return;
        }

        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form = [...$this->form, 'kind' => ItemKind::Service->value,
                'service_location' => 'customer', 'price_type' => ServicePriceType::StartingFrom->value, 'is_in_stock' => true,
                'duration_min_minutes' => '60', 'duration_max_minutes' => '90'];
            $this->syncStatus(null);

            return;
        }

        $service = $this->ownService($id);
        abort_if($service === null, 404);

        // The row's own kind decides the form, whatever the store sells now.
        if ($service->kind !== ItemKind::Service) {
            $this->redirectRoute('seller.item.edit', ['id' => $id], navigate: true);

            return;
        }

        $this->itemId = (int) $service->id;
        // These decide which fields the form shows, so they go first.
        $this->form['category_id'] = $this->subcategoryValue($service);
        $this->form['price_type'] = $service->price_type->value;
        $this->form['service_location'] = $this->locationOf($service);
        $this->fillForm($this->valuesFrom($service));
        $this->loadAttributes($service);
        $this->loadPhotos($service);
        $this->syncStatus($service);
    }

    public function render(): View
    {
        $title = $this->isEditing() ? 'Edit service' : 'Add service';

        return parent::render()->layoutData([
            'pageTitle' => $title,
            'breadcrumbs' => [
                ['label' => 'Services', 'route' => 'seller.service.index'],
                ['label' => $title],
            ],
        ]);
    }

    public function isEditing(): bool
    {
        return $this->itemId !== null;
    }

    protected function formConfig(): FormConfig
    {
        $config = FormConfig::make($this->isEditing() ? 'Edit service' : 'Add service')
            ->subtitle('Customers can book your service once it is live and you have weekly slots.')
            ->section('Basic details', [
                ...$this->kindFields(),
                Field::text('name', 'Service name')->required()->width(6)
                    ->placeholder('Deep Home Cleaning'),
                $this->subcategoryField(),
                Field::textarea('short_description', 'Short description')->width(6)->rows(2)
                    ->placeholder('Full-home deep clean by a trained team.')
                    ->hint('Optional. One or two lines shown near the name.'),
                Field::textarea('description', "What's included")->fullWidth()->rows(5)
                    ->placeholder("Kitchen degreasing, bathroom scrub, dusting of every room.\nMaterials and equipment brought by us.")
                    ->hint('Shown on the service page under "What this service includes".'),
            ], 'What the service is and where customers find it.', 'fa-solid fa-screwdriver-wrench');

        if (($specifications = $this->attributeSectionFields()) !== []) {
            $config->section('Specifications', $specifications,
                'Details ZooneOne set up for this subcategory.', 'fa-solid fa-list-check');
        }

        $config
            ->section('Photos', [
                Field::view('photos', 'Service photos', 'seller-catalog::photos-field'),
            ], 'Up to 8 photos, JPG, PNG or WebP, 10 MB each. We reduce them automatically. The first photo is the cover.', 'fa-solid fa-images')
            ->section('Price & time', $this->priceAndTimeFields(),
                'Saving a new service also creates a "Standard" package from these values.',
                'fa-solid fa-indian-rupee-sign')
            ->section('Where & visit fee', $this->placeFields(), null, 'fa-solid fa-location-dot')
            ->section('Status', [
                Field::view('status', 'Status', 'seller-catalog::review-field'),
            ], null, 'fa-solid fa-circle-check')
            ->submitLabel($this->isEditing() ? 'Save service' : 'Create service')
            ->cancelRoute('seller.service.index');

        if ($this->isEditing()) {
            $config->after('seller-catalog::service-packages-panel', ['itemId' => $this->itemId]);
        }

        return $config;
    }

    protected function persist(): ?string
    {
        $store = $this->store();
        $service = $this->itemId === null ? null : $this->ownService($this->itemId);

        if ($this->itemId !== null && $service === null) {
            session()->flash('error', 'That service is no longer in your catalog.');

            return route('seller.service.index');
        }

        $data = ItemData::fromArray([
            'seller_id' => (int) $store->id,
            // UpsertItemAction refuses a service for a store that sells none.
            'kind' => ItemKind::Service,
            'category_id' => $this->form['category_id'],
            'name' => $this->form['name'],
            'description' => $this->form['description'],
            'short_description' => $this->form['short_description'] ?? '',
            // A quotation service has no price of its own: each booking is quoted.
            'price_rupees' => $this->quotation() ? '0' : $this->form['price_rupees'],
            'is_in_stock' => $this->form['is_in_stock'],
            'unit_label' => 'service',
            'slug' => $service?->slug ?? app(ItemSlug::class)->free((string) $this->form['name'], (int) $store->id),
        ]);

        $publish = app(PublishOwnItemAction::class);
        $upserted = app(UpsertItemAction::class)->handle($data, $service);
        $this->persistAttributes($upserted);
        $saved = $publish->handle($upserted, auth()->user());

        try {
            $saved = app(SaveServiceDetailsAction::class)->handle($saved, ServiceDetailsData::fromArray($this->form));
        } catch (BookingBlockedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());
            $this->itemId = (int) $saved->id;

            return null;
        }

        $this->persistPhotos($saved);

        session()->flash('success', '"'.$saved->name.'" saved'
            .($saved->status->canSell() ? '. It shows to customers while your store is published.' : '.'));

        return $this->backToList();
    }

    protected function formKind(): ItemKind
    {
        return ItemKind::Service;
    }

    protected function listRoute(): string
    {
        return 'seller.service.index';
    }

    /** The service as typed. The form has no GST box: a saved service keeps its own rate. */
    protected function receiveItem(): Item
    {
        $gstRateId = $this->itemId === null ? null : $this->ownService($this->itemId)?->gst_rate_id;

        return $this->receiveItemAsTyped($gstRateId === null ? null : (int) $gstRateId);
    }

    /** @return array<string, mixed> */
    private function valuesFrom(Item $service): array
    {
        $rupees = fn (?int $paise): string => $paise ? Money::fromPaise($paise)->toRupees() : '';

        return [
            'name' => $service->name,
            'category_id' => $this->subcategoryValue($service),
            'description' => $service->description ?? '',
            'short_description' => $service->short_description ?? '',
            'price_rupees' => $service->isQuotationOnly() ? '' : $service->price()->toRupees(),
            'compare_at_rupees' => $rupees($service->compare_at_price_paise),
            'duration_min_minutes' => (string) ($service->duration_min_minutes ?? ''),
            'duration_max_minutes' => (string) ($service->duration_max_minutes ?? ''),
            'service_location' => $this->locationOf($service),
            'price_type' => $service->price_type->value,
            'visit_fee_rupees' => $rupees((int) $service->visit_fee_paise),
            'is_in_stock' => (bool) $service->is_in_stock,
        ];
    }

    /** The one place choice the form shows, from the stored flags. */
    private function locationOf(Item $service): string
    {
        return match (true) {
            (bool) $service->serves_online => 'online',
            $service->serves_at_customer && $service->serves_at_provider => 'both',
            (bool) $service->serves_at_provider => 'shop',
            default => 'customer',
        };
    }

    private function ownService(int $id): ?Item
    {
        return app(ServiceRepositoryContract::class)->findOwnedService($id, (int) $this->store()->id);
    }
}
