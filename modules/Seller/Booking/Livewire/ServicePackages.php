<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\Data\ServicePackageData;
use App\Actions\Booking\SaveServiceOptionsAction;
use App\Actions\Booking\SaveServicePackageAction;
use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;

/**
 * Packages, places and visit fee for one of the store's services. A service
 * is an ordinary catalog item (created under Catalog); a package is a child
 * row with its own price and duration, moderated with its parent.
 */
#[Layout('cuba.layouts.master')]
final class ServicePackages extends Component
{
    #[Url(as: 'service')]
    public int $serviceId = 0;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $atCustomer = true;

    public bool $atProvider = false;

    public string $visitFee = '';

    public function mount(ServiceRepositoryContract $services): void
    {
        $owned = $services->ownedServices($this->sellerId());
        $this->serviceId = $owned->contains('id', $this->serviceId) ? $this->serviceId : (int) ($owned->first()?->id ?? 0);
        $this->loadOptions();
        $this->resetForm();
    }

    public function updatedServiceId(): void
    {
        $this->loadOptions();
        $this->resetForm();
    }

    public function edit(int $packageId): void
    {
        $package = $this->service()?->packages->firstWhere('id', $packageId);

        if ($package !== null) {
            $this->editingId = (int) $package->id;
            $this->form = [
                'name' => $package->name,
                'description' => (string) $package->description,
                'price_rupees' => number_format($package->price_paise / 100, 2, '.', ''),
                'compare_at_rupees' => $package->compare_at_price_paise ? number_format($package->compare_at_price_paise / 100, 2, '.', '') : '',
                'duration_min_minutes' => (string) $package->duration_min_minutes,
                'duration_max_minutes' => (string) $package->duration_max_minutes,
                'is_in_stock' => (bool) $package->is_in_stock,
            ];
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = ['name' => '', 'description' => '', 'price_rupees' => '', 'compare_at_rupees' => '', 'duration_min_minutes' => '60', 'duration_max_minutes' => '90', 'is_in_stock' => true];
        $this->resetValidation();
    }

    public function savePackage(SaveServicePackageAction $save): void
    {
        $service = $this->service() ?? abort(404);
        $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.price_rupees' => ['required', 'numeric', 'min:1'],
            'form.compare_at_rupees' => ['nullable', 'numeric'],
            'form.duration_min_minutes' => ['required', 'integer'],
            'form.duration_max_minutes' => ['required', 'integer'],
            'form.description' => ['nullable', 'string', 'max:300'],
        ], [
            'form.name.required' => 'Enter a package name.',
            'form.price_rupees.required' => 'Enter a price.',
            'form.price_rupees.min' => 'Enter a price above zero.',
            'form.duration_min_minutes.required' => 'Enter the shortest time in minutes.',
            'form.duration_max_minutes.required' => 'Enter the longest time in minutes.',
        ]);

        try {
            $package = $this->editingId === null ? null : $service->packages->firstWhere('id', $this->editingId);
            $save->handle($service, ServicePackageData::fromArray($this->form), $package);
        } catch (BookingBlockedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());

            return;
        }

        session()->now('success', 'Package saved.');
        $this->resetForm();
    }

    public function saveOptions(SaveServiceOptionsAction $save): void
    {
        $service = $this->service() ?? abort(404);
        $this->validate(['visitFee' => ['nullable', 'numeric', 'min:0']], ['visitFee.numeric' => 'Enter the visit fee in rupees.']);

        try {
            $save->handle($service, $this->atCustomer, $this->atProvider, $this->visitFee);
        } catch (BookingBlockedException $e) {
            $this->addError($e->field === 'serves_at_customer' ? 'atCustomer' : 'visitFee', $e->getMessage());

            return;
        }

        session()->now('success', 'Service options saved.');
    }

    public function render(ServiceRepositoryContract $services): View
    {
        return view('seller-booking::packages', [
            'services' => $services->ownedServices($this->sellerId()),
            'service' => $this->service(),
        ])->layoutData([
            'pageTitle' => 'Service packages',
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => 'Packages']],
        ]);
    }

    private function loadOptions(): void
    {
        $service = $this->service();
        $this->atCustomer = (bool) ($service?->serves_at_customer ?? true);
        $this->atProvider = (bool) ($service?->serves_at_provider ?? false);
        $this->visitFee = $service ? number_format(((int) $service->visit_fee_paise) / 100, 2, '.', '') : '';
    }

    private function service(): ?Item
    {
        return $this->serviceId === 0 ? null : app(ServiceRepositoryContract::class)->findOwnedService($this->serviceId, $this->sellerId());
    }

    private function sellerId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
