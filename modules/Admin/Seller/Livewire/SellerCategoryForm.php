<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\ChangeSellerCategoryAction;
use App\Exceptions\SellerCategoryBlockedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/**
 * Menu 3 — the one marketplace category a store sells in. Admin only, and
 * only while the store has no products or services (ChangeSellerCategoryAction).
 */
#[Layout('cuba.layouts.master')]
class SellerCategoryForm extends ResourceForm
{
    public int $sellerId;

    public string $storeName = '';

    public function mount(int $id): void
    {
        $seller = Seller::query()->find($id);
        abort_if($seller === null, 404);

        $this->sellerId = (int) $seller->id;
        $this->storeName = (string) $seller->store_name;
        $this->form = $this->blankForm();
        $this->fillForm(['category_id' => (string) ($seller->category_id ?? '')]);
    }

    protected function formConfig(): FormConfig
    {
        $hasItems = $this->seller()->items()->exists();

        return FormConfig::make("Marketplace category — {$this->storeName}")
            ->subtitle($hasItems
                ? 'This store already has products or services, so its category cannot change.'
                : 'The store adds products only under subcategories of this category.')
            ->section('Category', [
                Field::select('category_id', 'Marketplace category', $this->options())
                    ->required()->width(6)->disabled($hasItems)
                    ->placeholder('Choose a category'),
            ])
            ->submitLabel('Save category')
            ->cancelRoute('admin.seller.review', ['id' => $this->sellerId]);
    }

    protected function rules(): array
    {
        return ['form.category_id' => ['required', 'integer', Rule::in(array_keys($this->options()))]];
    }

    protected function validationMessages(): array
    {
        return [
            'form.category_id.required' => 'Choose the marketplace category this store sells in.',
            'form.category_id.integer' => 'Choose one of the listed categories.',
            'form.category_id.in' => 'Choose an active marketplace category offered for this store type.',
        ];
    }

    protected function persist(): ?string
    {
        try {
            app(ChangeSellerCategoryAction::class)->handle($this->seller(), (int) $this->form['category_id'], auth()->user());
        } catch (SellerCategoryBlockedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', "Marketplace category of \"{$this->storeName}\" saved.");

        return route('admin.seller.review', ['id' => $this->sellerId]);
    }

    /** @return array<int, string> */
    private function options(): array
    {
        return app(CatalogRepositoryContract::class)->activeCategoryOptions((int) $this->seller()->super_category_id);
    }

    private function seller(): Seller
    {
        return Seller::query()->findOrFail($this->sellerId);
    }
}
