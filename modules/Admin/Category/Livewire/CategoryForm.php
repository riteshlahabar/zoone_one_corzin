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

/** Menu 2 — create and edit a category node. */
#[Layout('cuba.layouts.master')]
class CategoryForm extends ResourceForm
{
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

        $this->fillForm([
            'super_category_id' => (string) $record->super_category_id,
            'parent_id' => (string) ($record->parent_id ?? ''),
            'name' => $record->name,
            'slug' => $record->slug,
            'icon' => $record->icon ?? '',
            'sort_order' => (string) $record->sort_order,
            'is_active' => (bool) $record->is_active,
            'default_gst_rate_id' => (string) ($record->default_gst_rate_id ?? ''),
        ]);
    }

    /** Changing the vertical empties the parent, since a tree never spans verticals. */
    public function updatedFormSuperCategoryId(): void
    {
        $this->form['parent_id'] = '';
    }

    protected function formConfig(): FormConfig
    {
        $catalog = app(CatalogRepositoryContract::class);
        $editing = $this->categoryId !== null;
        $superCategoryId = (int) ($this->form['super_category_id'] ?? 0);

        $parentOptions = $superCategoryId > 0
            ? $catalog->categoryOptions($superCategoryId, $this->categoryId)
            : [];

        return FormConfig::make($editing ? 'Edit category' : 'New category')
            ->section('Placement', [
                Field::select('super_category_id', 'Super category', $catalog->superCategoryOptions())
                    ->required()->width(6)
                    ->hint('A category belongs to exactly one vertical.'),
                Field::select('parent_id', 'Parent category', $parentOptions)
                    ->width(6)
                    ->placeholder($superCategoryId > 0 ? 'None — this is a root category' : 'Choose a super category first')
                    ->hint('Leave empty for a top-level category.'),
            ])
            ->section('Details', [
                Field::text('name', 'Name')->required()->width(4),
                Field::text('slug', 'Slug')->width(4)
                    ->hint('Leave blank to generate it from the name.'),
                Field::text('icon', 'Icon')->width(4)
                    ->hint('Optional sprite id.'),
                Field::number('sort_order', 'Sort order')->required()->width(4),
                Field::checkbox('is_active', 'Active')->width(4),
                Field::select('default_gst_rate_id', 'Default GST rate', app(GstRateRepositoryContract::class)->options())->width(4)
                    ->placeholder('None (0%)')->hint('Used for products whose seller picked no GST rate.'),
            ])
            ->submitLabel($editing ? 'Save changes' : 'Create category')
            ->cancelRoute('admin.category.index');
    }

    protected function rules(): array
    {
        return [
            'form.super_category_id' => ['required', 'integer', 'exists:super_categories,id'],
            'form.parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')
                    ->where('super_category_id', (int) ($this->form['super_category_id'] ?? 0)),
            ],
            'form.name' => ['required', 'string', 'max:120'],
            'form.slug' => [
                'nullable', 'string', 'max:140', 'alpha_dash',
                Rule::unique('categories', 'slug')
                    ->where('super_category_id', (int) ($this->form['super_category_id'] ?? 0))
                    ->ignore($this->categoryId),
            ],
            'form.icon' => ['nullable', 'string', 'max:80'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'form.is_active' => ['boolean'],
            'form.default_gst_rate_id' => ['nullable', 'integer', 'exists:gst_rates,id'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.super_category_id.required' => 'Choose the vertical this category belongs to.',
            'form.super_category_id.exists' => 'That super category no longer exists.',
            'form.parent_id.exists' => 'The parent must be a category inside the same super category.',
            'form.name.required' => 'Give this category a name.',
            'form.slug.unique' => 'Another category in this vertical already uses this slug.',
            'form.slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'form.sort_order.required' => 'Enter a sort order. Use 0 to put it first.',
            'form.default_gst_rate_id.exists' => 'Choose one of the listed GST rates.',
        ];
    }

    protected function persist(): ?string
    {
        $data = CategoryData::fromArray($this->form);

        try {
            if ($this->categoryId === null) {
                $record = app(CreateCategoryAction::class)->handle($data);
                session()->flash('success', "\"{$record->name}\" was created.");
            } else {
                $record = Category::query()->findOrFail($this->categoryId);
                app(UpdateCategoryAction::class)->handle($record, $data);
                session()->flash('success', "\"{$record->name}\" was updated.");
            }
        } catch (InvalidArgumentException $e) {
            // A tree rule the validator cannot express, reported on the field it concerns.
            $this->addError('form.parent_id', $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        return route('admin.category.index');
    }
}
