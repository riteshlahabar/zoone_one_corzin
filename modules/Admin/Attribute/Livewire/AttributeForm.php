<?php

declare(strict_types=1);

namespace Modules\Admin\Attribute\Livewire;

use App\Actions\Catalog\SaveCatalogAttributeAction;
use App\Enums\AttributeInputType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\CatalogAttribute;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;

/**
 * One dynamic attribute of a subcategory: name, input type, options,
 * required, used for variations (point 14 — nothing more).
 */
#[Layout('cuba.layouts.master')]
class AttributeForm extends ResourceForm
{
    public ?int $attributeId = null;

    public function mount(?int $id = null): void
    {
        $this->attributeId = $id;
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form['input_type'] = AttributeInputType::Dropdown->value;
            $this->form['sort_order'] = 0;

            return;
        }

        $attribute = CatalogAttribute::query()->with('options')->find($id);
        abort_if($attribute === null, 404);

        // The input type decides which fields the form has, so it goes first.
        $this->form['input_type'] = $attribute->input_type->value;
        $this->fillForm([
            'category_id' => (string) $attribute->category_id,
            'name' => $attribute->name,
            'input_type' => $attribute->input_type->value,
            'options' => $attribute->options->pluck('value')->implode("\n"),
            'is_required' => $attribute->is_required,
            'is_variation' => $attribute->is_variation,
            'sort_order' => (string) $attribute->sort_order,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $editing = $this->attributeId !== null;
        $type = AttributeInputType::tryFrom((string) ($this->form['input_type'] ?? ''));

        $fields = [
            Field::select('category_id', 'Subcategory', app(CatalogRepositoryContract::class)->allSubcategoryOptions())
                ->required()->width(6)->placeholder('Choose a subcategory')->searchable('subcategory'),
            Field::text('name', 'Attribute name')->required()->width(6)->placeholder('RAM'),
            Field::select('input_type', 'Input type', AttributeInputType::options())->required()->width(4)->live(),
            Field::number('sort_order', 'Sort order')->required()->width(4),
            Field::checkbox('is_required', 'Required')->width(4)
                ->hint('Sellers must fill it in before saving.'),
        ];

        if ($type?->hasOptions()) {
            $fields[] = Field::textarea('options', 'Options')->required()->width(6)->rows(6)
                ->placeholder("4 GB\n8 GB\n12 GB")
                ->hint('One per line. An option used by listings cannot be removed.');
        }

        if ($type === AttributeInputType::Dropdown) {
            $fields[] = Field::checkbox('is_variation', 'Used for variations')->width(6)
                ->hint('Sellers can make variations of a product from these options, such as Size or Colour.');
        }

        return FormConfig::make($editing ? 'Edit attribute' : 'New attribute')
            ->section('Attribute', $fields)
            ->submitLabel($editing ? 'Save changes' : 'Create attribute')
            ->cancelRoute('admin.attribute.index');
    }

    protected function rules(): array
    {
        return [
            'form.category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNotNull('parent_id')],
            'form.name' => ['required', 'string', 'max:60'],
            'form.input_type' => ['required', Rule::enum(AttributeInputType::class)],
            'form.options' => ['nullable', 'string', 'max:5000'],
            'form.is_required' => ['boolean'],
            'form.is_variation' => ['boolean'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.category_id.required' => 'Choose the subcategory this attribute belongs to.',
            'form.category_id.exists' => 'Choose one of the listed subcategories.',
            'form.name.required' => 'Give the attribute a name, such as RAM or Size.',
            'form.name.max' => 'Keep the name to 60 characters or fewer.',
            'form.input_type.required' => 'Choose how sellers enter this attribute.',
            'form.options.max' => 'Keep the options under 5000 characters.',
            'form.sort_order.required' => 'Enter a sort order. Use 0 to put it first.',
            'form.sort_order.integer' => 'The sort order must be a whole number.',
        ];
    }

    protected function persist(): ?string
    {
        $attribute = $this->attributeId === null ? null : CatalogAttribute::query()->find($this->attributeId);
        $options = preg_split('/\r\n|\r|\n/', (string) ($this->form['options'] ?? '')) ?: [];

        foreach ($options as $option) {
            if (mb_strlen(trim($option)) > 100) {
                $this->addError('form.options', 'Keep each option to 100 characters or fewer.');
                $this->focusFirstInvalid();

                return null;
            }
        }

        try {
            $saved = app(SaveCatalogAttributeAction::class)->handle([
                'category_id' => (int) $this->form['category_id'],
                'name' => trim((string) $this->form['name']),
                'input_type' => AttributeInputType::from((string) $this->form['input_type']),
                'is_required' => (bool) $this->form['is_required'],
                'is_variation' => (bool) ($this->form['is_variation'] ?? false),
                'sort_order' => (int) $this->form['sort_order'],
                'options' => $options,
            ], $attribute);
        } catch (InvalidArgumentException $e) {
            $this->addError(match ($e->getCode()) {
                SaveCatalogAttributeAction::FIELD_CATEGORY => 'form.category_id',
                SaveCatalogAttributeAction::FIELD_TYPE => 'form.input_type',
                SaveCatalogAttributeAction::FIELD_OPTIONS => 'form.options',
                SaveCatalogAttributeAction::FIELD_VARIATION => 'form.is_variation',
                default => 'form.name',
            }, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', "\"{$saved->name}\" was saved.");

        return route('admin.attribute.index');
    }
}
