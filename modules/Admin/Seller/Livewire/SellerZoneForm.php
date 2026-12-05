<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\Data\SellerZoneData;
use App\Actions\Seller\UpdateSellerZoneAction;
use App\Enums\DeliveryType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\SellerRepositoryContract;
use Livewire\Attributes\Layout;

/**
 * Menu 3 — the serviceability zone and trading window of one store.
 * Collects input only; UpdateSellerZoneAction owns the write.
 */
#[Layout('cuba.layouts.master')]
class SellerZoneForm extends ResourceForm
{
    public int $sellerId;

    public string $storeName = '';

    public function mount(int $id): void
    {
        $seller = app(SellerRepositoryContract::class)->find($id);
        abort_if($seller === null, 404);

        $this->sellerId = $seller->id;
        $this->storeName = $seller->store_name;
        $this->form = $this->blankForm();

        $this->fillForm([
            'lat' => (string) $seller->lat,
            'lng' => (string) $seller->lng,
            'zone_radius_km' => (string) $seller->zone_radius_km,
            'delivery_type' => $seller->delivery_type->value,
            'opens_at' => substr((string) $seller->opens_at, 0, 5),
            'closes_at' => substr((string) $seller->closes_at, 0, 5),
            'is_open' => (bool) $seller->is_open,
            'min_order_rupees' => $seller->min_order_paise === null
                ? ''
                : $seller->minOrder()->toRupees(),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make("Zone and trading hours — {$this->storeName}")
            ->subtitle('Serviceability is a radius around these coordinates. No fleet, no GPS in v1.')
            ->section('Service zone', [
                Field::text('lat', 'Latitude')->required()->width(4)
                    ->placeholder('18.5204303')
                    ->hint('Decimal degrees, as stored: decimal(10,7).'),
                Field::text('lng', 'Longitude')->required()->width(4)
                    ->placeholder('73.8567437'),
                Field::number('zone_radius_km', 'Zone radius')->required()->width(4)
                    ->suffix('km')
                    ->hint('How far this store will deliver, 0.1 to 50 km.'),
            ])
            ->section('Trading', [
                Field::select('delivery_type', 'Delivery mode', DeliveryType::options())
                    ->required()->width(4)
                    ->hint('Seller delivers or customer collects. There is no fleet in v1.'),
                Field::time('opens_at', 'Opens at')->required()->width(4)
                    ->hint('IST. An overnight window is allowed — 22:00 to 02:00 works.'),
                Field::time('closes_at', 'Closes at')->required()->width(4),
                Field::money('min_order_rupees', 'Minimum order')->width(4)
                    ->hint('Leave blank to inherit the vertical floor. Stored as integer paise.'),
                Field::checkbox('is_open', 'Shutter open')->width(4)
                    ->hint('Only an approved store can actually trade while this is on.'),
            ])
            ->submitLabel('Save zone')
            ->cancelRoute('admin.seller.review', ['id' => $this->sellerId]);
    }

    protected function rules(): array
    {
        return [
            'form.lat' => ['required', 'numeric', 'between:-90,90'],
            'form.lng' => ['required', 'numeric', 'between:-180,180'],
            'form.zone_radius_km' => ['required', 'numeric', 'min:0.1', 'max:50'],
            'form.delivery_type' => ['required', 'in:'.implode(',', DeliveryType::values())],
            'form.opens_at' => ['required', 'date_format:H:i'],
            'form.closes_at' => ['required', 'date_format:H:i', 'different:form.opens_at'],
            'form.is_open' => ['boolean'],
            'form.min_order_rupees' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.lat.required' => 'Enter the store latitude, for example 18.5204303.',
            'form.lat.between' => 'A latitude sits between -90 and 90.',
            'form.lng.required' => 'Enter the store longitude, for example 73.8567437.',
            'form.lng.between' => 'A longitude sits between -180 and 180.',
            'form.zone_radius_km.required' => 'Enter how many km this store delivers to.',
            'form.zone_radius_km.min' => 'A zone of less than 0.1 km serves nobody.',
            'form.zone_radius_km.max' => 'Keep the zone under 50 km — this is hyperlocal delivery.',
            'form.delivery_type.required' => 'Choose whether the seller delivers or the customer collects.',
            'form.delivery_type.in' => 'That delivery mode is not one this marketplace offers.',
            'form.opens_at.required' => 'Enter the opening time in IST.',
            'form.opens_at.date_format' => 'Enter the opening time as HH:mm, for example 09:00.',
            'form.closes_at.required' => 'Enter the closing time in IST.',
            'form.closes_at.date_format' => 'Enter the closing time as HH:mm, for example 21:00.',
            'form.closes_at.different' => 'Opening and closing time cannot be the same moment.',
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

        app(UpdateSellerZoneAction::class)->handle($seller, SellerZoneData::fromArray($this->form));

        session()->flash('success', "The zone and trading hours for \"{$seller->store_name}\" were saved.");

        return route('admin.seller.review', ['id' => $this->sellerId]);
    }
}
