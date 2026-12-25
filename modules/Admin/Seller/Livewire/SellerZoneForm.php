<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\Data\SellerZoneData;
use App\Actions\Seller\UpdateSellerZoneAction;
use App\Enums\DeliveryType;
use App\Enums\ItemKind;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\SellerItemKinds;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/**
 * Menu 3 — the serviceability zone and trading window of one store.
 * Collects input only; UpdateSellerZoneAction owns the write.
 */
#[Layout('cuba.layouts.master')]
class SellerZoneForm extends ResourceForm
{
    public int $sellerId;

    public string $storeName = '';

    /** "Delivery Areas", "Service Areas" or "Booking Areas", as the seller's own menu says it. */
    #[Locked]
    public string $areasLabel = '';

    /** A service or a room is booked, not delivered, so its store is not asked how. */
    #[Locked]
    public bool $sellsServices = false;

    /** A store whose pincode has no location yet has none either: it is not demanded. */
    #[Locked]
    public bool $hasLocation = false;

    public function mount(int $id): void
    {
        $seller = app(SellerRepositoryContract::class)->find($id);
        abort_if($seller === null, 404);

        $this->sellerId = $seller->id;
        $this->storeName = $seller->store_name;
        $this->hasLocation = $seller->hasLocation();
        $this->sellsServices = ! SellerItemKinds::allows($seller, ItemKind::Product);
        $this->areasLabel = SellerItemKinds::type($seller)->areasLabel();
        $this->form = $this->blankForm();

        $this->fillForm([
            'lat' => (string) $seller->lat,
            'lng' => (string) $seller->lng,
            'delivery_type' => $seller->delivery_type->value,
            'is_open' => (bool) $seller->is_open,
            'min_order_rupees' => $seller->min_order_paise === null
                ? ''
                : $seller->minOrder()->toRupees(),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make("Zone and trading — {$this->storeName}")
            ->subtitle("Where the store sells is set by the seller under {$this->areasLabel}. These coordinates place it on the map.")
            ->section('Shop location', [
                Field::text('lat', 'Latitude')->required($this->hasLocation)->width(6)
                    ->placeholder('18.5204303')
                    ->hint('Copy it from Google Maps: press and hold on the shop, then paste the first number it shows.'),
                Field::text('lng', 'Longitude')->required($this->hasLocation)->width(6)
                    ->placeholder('73.8567437'),
            ])
            ->section('Trading', [
                ...($this->sellsServices ? [] : [Field::select('delivery_type', 'Delivery mode', DeliveryType::options())
                    ->required()->width(4)
                    ->hint('The seller delivers, the customer collects, or both. ZooneOne does not deliver orders itself.')]),
                Field::money('min_order_rupees', 'Minimum order')->width(4)
                    ->hint('Leave blank for no minimum order. Weekly hours are set by the seller.'),
                Field::checkbox('is_open', 'Store switched on')->width(4)
                    ->hint('The same switch as on the seller dashboard. Only an approved store can take orders while it is on.'),
            ])
            ->submitLabel('Save zone')
            ->cancelRoute('admin.seller.review', ['id' => $this->sellerId]);
    }

    protected function rules(): array
    {
        return [
            'form.lat' => [$this->hasLocation ? 'required' : 'nullable', 'required_with:form.lng', 'numeric', 'between:-90,90'],
            'form.lng' => [$this->hasLocation ? 'required' : 'nullable', 'required_with:form.lat', 'numeric', 'between:-180,180'],
            'form.delivery_type' => $this->sellsServices ? ['exclude'] : ['required', 'in:'.implode(',', DeliveryType::values())],
            'form.is_open' => ['boolean'],
            'form.min_order_rupees' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.lat.required' => 'Enter the store latitude, for example 18.5204303.',
            'form.lat.required_with' => 'Enter the latitude too: a location needs both numbers.',
            'form.lng.required_with' => 'Enter the longitude too: a location needs both numbers.',
            'form.lat.between' => 'A latitude sits between -90 and 90.',
            'form.lng.required' => 'Enter the store longitude, for example 73.8567437.',
            'form.lng.between' => 'A longitude sits between -180 and 180.',
            'form.delivery_type.required' => 'Choose whether the seller delivers or the customer collects.',
            'form.delivery_type.in' => 'That delivery mode is not one this marketplace offers.',
            'form.min_order_rupees.numeric' => 'The minimum order must be an amount in rupees, like 149.50.',
        ];
    }

    protected function persist(): ?string
    {
        $seller = app(SellerRepositoryContract::class)->find($this->sellerId);

        if ($seller === null) {
            $this->addError('form.lat', 'This store no longer exists.');

            return null;
        }

        // Not asked on a service store: whatever is stored stays.
        $input = $this->sellsServices
            ? [...$this->form, 'delivery_type' => $seller->delivery_type->value]
            : $this->form;

        app(UpdateSellerZoneAction::class)->handle($seller, SellerZoneData::fromArray($input), auth()->user());

        session()->flash('success', "The zone and trading settings for \"{$seller->store_name}\" were saved.");

        return route('admin.seller.review', ['id' => $this->sellerId]);
    }
}
