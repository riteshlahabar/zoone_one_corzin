<?php

declare(strict_types=1);

namespace Modules\Seller\Trader\Livewire;

use App\Actions\Trader\Data\TraderDetailsData;
use App\Actions\Trader\SaveTraderDetailsAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\TraderDetailRepositoryContract;
use App\Trader\TraderDetailRules;
use App\Trader\TraderFields;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Modules\Seller\Catalog\Livewire\Concerns\HandlesItemPhotos;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

/**
 * Trader → Trader details: what the open store adds to its store page as a
 * trader. Name, phone, address, hours, description, cover and logo stay in
 * Store Management. No {id}: the store is always the open one.
 */
#[Layout('cuba.layouts.master')]
final class TraderDetailsForm extends ResourceForm
{
    use Concerns\OpensTraderStore;
    use HandlesItemPhotos;
    use StaysOnItsStore, UsesStoreWords;

    public function mount(): void
    {
        $detail = app(TraderDetailRepositoryContract::class)->of($this->owner());
        $this->form = TraderFields::detailValues($detail);
        $this->loadPhotoPaths($detail?->photos ?? []);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Trader details')
            ->subtitle('Customers see these on your page in Market Yard. Name, phone, address, opening hours, description, cover and logo are in Store Management.')
            ->section('Trader details', TraderFields::details($this->subcategories(), withWhatsApp: true), null, 'fa-solid fa-truck')
            ->section('Buying information', TraderFields::buying(), 'Short answers for buyers. Customers see only what you fill in.', 'fa-solid fa-circle-info')
            ->section('More photos', [
                Field::view('photos', 'Photos', 'seller-catalog::photos-field')->fullWidth()->errorPrefixes('photoOrder', 'incomingPhotos', 'newPhotos.'),
            ], null, 'fa-solid fa-image')
            ->submitLabel('Save details');
    }

    protected function rules(): array
    {
        return [
            ...TraderDetailRules::rules(array_keys($this->subcategories())),
            'form.trader_whatsapp' => ['nullable', 'string', 'regex:/^(?:\+?91[ \-]?)?[6-9][0-9]{4}[ \-]?[0-9]{5}$/'],
            ...$this->photoRules(),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            ...TraderDetailRules::messages(),
            'form.trader_whatsapp.regex' => 'Enter a 10-digit WhatsApp number starting with 6, 7, 8 or 9.',
            ...$this->photoMessages(),
        ];
    }

    protected function persist(): ?string
    {
        app(SaveTraderDetailsAction::class)->handle($this->owner(), TraderDetailsData::fromForm($this->form), $this->orderedPhotos());
        session()->flash('success', 'Trader details saved.');

        return route('seller.trader.details');
    }

    /** @return array<int, string> */
    private function subcategories(): array
    {
        return TraderFields::subcategories(
            app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store()),
            app(TraderDetailRepositoryContract::class)->of($this->owner()),
        );
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Trader details',
            'breadcrumbs' => [['label' => 'Products', 'route' => 'seller.trader.products'], ['label' => 'Trader details']],
        ]);
    }
}
