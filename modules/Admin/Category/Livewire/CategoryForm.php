<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\Data\CategoryData;
use App\Actions\Catalog\UpdateCategoryAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\GstRateRepositoryContract;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Modules\Admin\Category\Livewire\Concerns\HandlesCategoryImage;

/**
 * Menu 2 — create and edit a marketplace category or a subcategory.
 *
 * Leave Parent empty for a marketplace category (it needs a super category:
 * Product, Services or Both). Pick a parent for a subcategory; it takes the
 * parent's super category. Two levels only — the actions enforce it.
 */
#[Layout('cuba.layouts.master')]
class CategoryForm extends ResourceForm
{
    use HandlesCategoryImage;

    public ?int $categoryId = null;

    public function mount(?int $id = null): void
    {
        $this->categoryId = $id;
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form['is_active'] = true;
            $this->form['sort_order'] = 0;

            return;
        }

        $record = app(CatalogRepositoryContract::class)->findCategory($id);
        abort_if($record === null, 404);

        $this->currentImage = $record->image_path;
        $this->fillForm([
            'business_type' => (string) ($record->business_type?->value ?? ''),
            'parent_id' => (string) ($record->parent_id ?? ''),
            'name' => $record->name,
            'sort_order' => (string) $record->sort_order,
            'is_active' => (bool) $record->is_active,
            'default_gst_rate_id' => (string) ($record->default_gst_rate_id ?? ''),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $editing = $this->categoryId !== null;
        $catalog = app(CatalogRepositoryContract::class);

        return FormConfig::make($editing ? 'Edit category' : 'New category or subcategory')
            ->section('Details', [
                Field::select('parent_id', 'Parent category', $catalog->rootCategoryOptions($this->categoryId))->width(4)
                    ->placeholder('None — a marketplace category')
                    ->hint('Pick a marketplace category to make this a subcategory of it.')->live(),
                // Point 67: a subcategory inherits its parent's business type, so it is not asked again.
                ...(($this->form['parent_id'] ?? '') === '' ? [
                    Field::select('business_type', 'Business type', $catalog->businessTypeOptions())->width(4)
                        ->placeholder('Product, Food or Service')
                        ->hint('Product, Food or Service. Its subcategories inherit it.'),
                ] : []),
                Field::text('name', 'Name')->required()->width(4),
                Field::number('sort_order', 'Sort order')->required()->width(4),
                Field::select('default_gst_rate_id', 'Default GST rate', app(GstRateRepositoryContract::class)->options())->width(4)
                    ->placeholder('None (0%)')->hint('Used for products whose seller picked no GST rate.'),
                Field::checkbox('is_active', 'Active')->width(4),
                Field::view('image', 'Image', 'admin::category.image-field')->width(6),
            ])
            ->submitLabel($editing ? 'Save changes' : 'Create category')
            ->cancelRoute('admin.category.index');
    }

    protected function rules(): array
    {
        return [
            'form.parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'form.business_type' => ['required_without:form.parent_id', 'nullable', 'in:product,food,service'],
            'form.name' => ['required', 'string', 'max:120'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'form.is_active' => ['boolean'],
            'form.default_gst_rate_id' => ['nullable', 'integer', 'exists:gst_rates,id'],
            ...$this->imageRules(),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.parent_id.exists' => 'Choose one of the listed marketplace categories as the parent.',
            'form.business_type.required_without' => 'Choose Product, Food or Service for this marketplace category.',
            'form.business_type.in' => 'Choose Product, Food or Service.',
            'form.name.required' => 'Give this category a name.',
            'form.name.max' => 'Keep the name to 120 characters or fewer.',
            'form.sort_order.required' => 'Enter a sort order. Use 0 to put it first.',
            'form.sort_order.integer' => 'The sort order must be a whole number.',
            'form.sort_order.min' => 'The sort order cannot be negative.',
            'form.default_gst_rate_id.exists' => 'Choose one of the listed GST rates.',
            ...$this->imageMessages(),
        ];
    }

    protected function persist(): ?string
    {
        try {
            if ($this->categoryId === null) {
                $record = app(CreateCategoryAction::class)->handle(CategoryData::fromArray($this->form));
                session()->flash('success', "\"{$record->name}\" was created.");
            } else {
                $record = Category::query()->findOrFail($this->categoryId);
                app(UpdateCategoryAction::class)->handle($record, CategoryData::fromArray($this->form));
                session()->flash('success', "\"{$record->name}\" was updated.");
            }

            $this->saveImage($record);
        } catch (InvalidArgumentException $e) {
            $this->addError(match ($e->getCode()) {
                CreateCategoryAction::FIELD_PARENT => 'form.parent_id',
                CreateCategoryAction::FIELD_NAME => 'form.name',
                default => 'form.business_type',
            }, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        return route('admin.category.index');
    }
}
