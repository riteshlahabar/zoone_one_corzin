<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\SellerCategoryData;
use App\Actions\Catalog\SellerCategory\SaveSellerCategoryAction;
use App\Enums\ItemKind;
use App\Exceptions\SellerCategoryBlockedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use App\Models\SellerCategory;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use App\Support\SellerItemKinds;
use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Shell\CurrentStore;

/**
 * Add or edit one of the store's own product / service categories. The
 * store is CurrentStore and the kind is the screen's; an edited row loads
 * through findOwned(), so another store's id (or the other kind's) is a 404.
 *
 * The linked marketplace category is chosen only from the store's own
 * registered admin categories of this kind, pre-selected with the first.
 */
#[Layout('cuba.layouts.master')]
abstract class OwnCategoryForm extends ResourceForm
{
    #[Locked]
    public ?int $categoryRowId = null;

    abstract protected function kind(): ItemKind;

    /** Route-name stem: seller.<stem>.index. */
    abstract protected function routeStem(): string;

    abstract protected function menuGroup(): string;

    public function mount(?int $id = null): void
    {
        abort_unless(SellerItemKinds::allows($this->store()->loadMissing('superCategory'), $this->kind()), 404);

        $this->form = $this->blankForm();

        if ($id === null) {
            $linkable = $this->linkableOptions();
            $this->fillForm([
                'category_id' => $linkable === [] ? '' : (string) array_key_first($linkable),
                'sort_order' => '0',
                'is_active' => true,
            ]);

            return;
        }

        $row = $this->ownRow($id);
        $this->categoryRowId = (int) $row->id;
        $this->fillForm([
            'name' => $row->name,
            'category_id' => (string) $row->category_id,
            'sort_order' => (string) $row->sort_order,
            'is_active' => (bool) $row->is_active,
        ]);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->heading(),
            'breadcrumbs' => [
                ['label' => $this->menuGroup()],
                ['label' => $this->kind()->label().' categories', 'route' => 'seller.'.$this->routeStem().'.index'],
                ['label' => $this->heading()],
            ],
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $noun = strtolower($this->kind()->label());

        return FormConfig::make($this->heading())
            ->subtitle("Your own shelves. Each {$noun} you add goes in one of these.")
            ->section('Category', [
                Field::text('name', 'Name')->required()->width(6)
                    ->placeholder($this->kind() === ItemKind::Service ? 'AC repair' : 'Cold drinks')
                    ->hint('2 to 50 characters. Unique among your '.$noun.' categories.'),
                Field::select('category_id', 'Linked marketplace category', $this->linkableOptions())
                    ->required()->width(6)
                    ->hint('Where customers find these '.$noun.'s, and what sets commission and GST. Change your marketplace categories under Account → Profile.'),
                Field::number('sort_order', 'Sort order')->width(6)->step('1')
                    ->hint('Lower numbers are listed first.'),
                Field::checkbox('is_active', 'Active')->width(6)
                    ->hint('Inactive categories are not offered on the '.$noun.' form.'),
            ], null, 'fa-solid fa-folder-tree')
            ->submitLabel($this->categoryRowId ? 'Save category' : 'Create category')
            ->cancelRoute('seller.'.$this->routeStem().'.index');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'min:2', 'max:50', $this->uniqueNameRule()],
            'form.category_id' => ['required', $this->linkableRule()],
            'form.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Enter the category name.',
            'form.name.min' => 'The category name must be at least 2 characters.',
            'form.name.max' => 'The category name cannot exceed 50 characters.',
            'form.category_id.required' => 'Choose the marketplace category these '.strtolower($this->kind()->label()).'s are listed under.',
            'form.sort_order.integer' => 'The sort order must be a whole number, such as 0 or 5.',
            'form.sort_order.min' => 'The sort order cannot be negative.',
            'form.sort_order.max' => 'The sort order cannot exceed 65535.',
        ];
    }

    protected function persist(): ?string
    {
        $existing = $this->categoryRowId === null ? null : $this->ownRow($this->categoryRowId);

        try {
            $saved = app(SaveSellerCategoryAction::class)
                ->handle($this->store(), $this->kind(), SellerCategoryData::fromArray($this->form), $existing);
        } catch (SellerCategoryBlockedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', "Category \"{$saved->name}\" saved.");

        return route('seller.'.$this->routeStem().'.index');
    }

    private function heading(): string
    {
        return ($this->categoryRowId ? 'Edit ' : 'Add ').strtolower($this->kind()->label()).' category';
    }

    /** @return array<int, string> */
    private function linkableOptions(): array
    {
        return app(SellerCategoryRepositoryContract::class)
            ->linkableCategoryOptions((int) $this->store()->id, $this->kind());
    }

    private function uniqueNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (app(SellerCategoryRepositoryContract::class)
                ->nameTaken((int) $this->store()->id, $this->kind(), (string) $value, $this->categoryRowId)) {
                $fail('You already have a '.strtolower($this->kind()->label()).' category with this name.');
            }
        };
    }

    private function linkableRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! array_key_exists((int) $value, $this->linkableOptions())) {
                $fail('Choose one of your own registered marketplace categories.');
            }
        };
    }

    private function ownRow(int $id): SellerCategory
    {
        return app(SellerCategoryRepositoryContract::class)->findOwned($id, (int) $this->store()->id, $this->kind())
            ?? abort(404);
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }
}
