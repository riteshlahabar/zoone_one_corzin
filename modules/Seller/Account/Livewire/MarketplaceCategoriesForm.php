<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Seller\ChangeMarketplaceCategoriesAction;
use App\Exceptions\SellerCategoryBlockedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use Illuminate\Contracts\View\View;
use Modules\Seller\Shell\CurrentStore;

/**
 * Account → Profile → Marketplace categories, nested below the profile form:
 * which admin categories this store sells in. Ticks only; the seller cannot
 * create an admin category. The store comes from CurrentStore and the posted
 * ids are re-checked by ChangeMarketplaceCategoriesAction, so no other store's
 * selection is reachable and no unlisted category can be added.
 */
final class MarketplaceCategoriesForm extends ResourceForm
{
    public function mount(): void
    {
        $this->form = ['category_ids' => $this->registeredIds()];
    }

    public function render(): View
    {
        return view('seller-account::partials.marketplace-categories', [
            'config' => $this->formConfig(),
        ]);
    }

    /**
     * id => name: active admin categories of the store's type, plus any the
     * store already sells in (so a since-deactivated one can still be unticked).
     *
     * @return array<int, string>
     */
    public function categoryChoices(): array
    {
        $store = $this->store();

        return app(CatalogRepositoryContract::class)->activeCategoryOptions((int) $store->super_category_id)
            + app(SellerCategoryRepositoryContract::class)->registeredCategoryOptions((int) $store->id);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Marketplace categories')
            ->section(null, [
                Field::view(ChangeMarketplaceCategoriesAction::FIELD, 'Categories you sell in',
                    'seller-account::partials.marketplace-category-checks')->required()->fullWidth(),
            ])
            ->submitLabel('Save categories');
    }

    protected function rules(): array
    {
        return [
            'form.category_ids' => ['required', 'array', 'min:1'],
            'form.category_ids.*' => ['integer'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.category_ids.required' => 'Keep at least one marketplace category.',
            'form.category_ids.min' => 'Keep at least one marketplace category.',
            'form.category_ids.*.integer' => 'Choose categories from the list.',
        ];
    }

    protected function persist(): ?string
    {
        try {
            $change = app(ChangeMarketplaceCategoriesAction::class)
                ->handle($this->store(), array_map('intval', (array) $this->form['category_ids']), auth()->user());
        } catch (SellerCategoryBlockedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        $this->form['category_ids'] = $this->registeredIds();
        session()->flash('success', $change['added'] === [] && $change['removed'] === []
            ? 'Nothing changed in your marketplace categories.'
            : 'Marketplace categories saved.');

        return route('seller.account');
    }

    /** @return list<string> Checkbox values are strings in the browser. */
    private function registeredIds(): array
    {
        return array_map('strval', array_keys(
            app(SellerCategoryRepositoryContract::class)->registeredCategoryOptions((int) $this->store()->id),
        ));
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }
}
