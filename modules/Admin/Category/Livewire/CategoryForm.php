<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\Data\CategoryData;
use App\Actions\Catalog\UpdateCategoryAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\GstRateRepositoryContract;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\Concerns\HandlesCategoryImage;

/**
 * Menu 2 — create and edit a marketplace category or a subcategory.
 *
 * A marketplace category has a business type and no parent. A subcategory has
 * a marketplace category, whose business type and default GST rate it uses. A
 * new record takes its level from the route, an existing one from itself;
 * neither can change it.
 */
#[Layout('cuba.layouts.master')]
class CategoryForm extends ResourceForm
{
    use HandlesCategoryImage;

    #[Locked]
    public ?int $categoryId = null;

    #[Locked]
    public CategoryLevel $level = CategoryLevel::Marketplace;

    public function mount(?int $id = null, ?CategoryLevel $level = null): void
    {
        $record = $id === null ? null : app(CatalogRepositoryContract::class)->findCategory($id);
        abort_if($id !== null && $record === null, 404);

        $this->categoryId = $id;
        $this->level = $record === null
            ? ($level ?? CategoryLevel::Marketplace)
            : CategoryLevel::of($record);
        $this->form = $this->blankForm();

        if ($record === null) {
            $this->form['is_active'] = true;
            $this->form['sort_order'] = 0;

            return;
        }

        // Opened at the other level's URL: go to its own, so the right menu item is highlighted.
        if ($level !== null && $level !== $this->level) {
            $this->redirectRoute('admin.'.$this->level->routeName('edit'), ['id' => $id]);

            return;
        }

        $this->currentImage = $this->takesImage() ? $record->image_path : null;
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
        $noun = $this->level->noun();

        return FormConfig::make(($editing ? 'Edit ' : 'New ').$noun)
            ->section('Details', [
                $this->levelField(),
                Field::text('name', 'Name')->required()->width(4),
                Field::number('sort_order', 'Sort order')->required()->width(4),
                ...$this->gstFields(),
                Field::checkbox('is_active', 'Active')->width(4),
                ...($this->takesImage() ? [Field::view('image', 'Image', 'admin::category.image-field')->width(6)] : []),
            ])
            ->submitLabel($editing ? 'Save changes' : "Create {$noun}")
            ->cancelRoute('admin.'.$this->level->routeName('index'));
    }

    protected function takesImage(): bool
    {
        return ! $this->level->isSubcategory();
    }

    /** The first field differs: what a marketplace category sells, or where a subcategory belongs. */
    private function levelField(): Field
    {
        $catalog = app(CatalogRepositoryContract::class);

        return $this->level->isSubcategory()
            ? Field::select('parent_id', 'Marketplace category', $catalog->rootCategoryOptions())->required()->width(4)
                ->placeholder('Choose a marketplace category')->searchable('category')
                ->hint('The subcategory takes its business type from it.')
            : Field::select('business_type', 'Business type', $catalog->businessTypeOptions())->required()->width(4)
                ->placeholder('Product, Food or Service')
                ->hint('Product, Food or Service. Its subcategories inherit it.');
    }

    /**
     * GST is asked for on a marketplace category only; its subcategories use it.
     *
     * @return list<Field>
     */
    private function gstFields(): array
    {
        return $this->level->isSubcategory() ? [] : [
            Field::select('default_gst_rate_id', 'Default GST rate', app(GstRateRepositoryContract::class)->options())->width(4)
                ->placeholder('None (0%)')
                ->hint('Used for products whose seller picked no GST rate, in this category and all its subcategories.'),
        ];
    }

    protected function rules(): array
    {
        return [
            ...($this->level->isSubcategory() ? [
                'form.parent_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
                'form.business_type' => ['prohibited'],
                'form.default_gst_rate_id' => ['prohibited'],
            ] : [
                'form.business_type' => ['required', 'in:product,food,service'],
                'form.parent_id' => ['prohibited'],
                'form.default_gst_rate_id' => ['nullable', 'integer', 'exists:gst_rates,id'],
            ]),
            'form.name' => ['required', 'string', 'max:120'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'form.is_active' => ['boolean'],
            ...($this->takesImage() ? $this->imageRules() : []),
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.parent_id.required' => 'Choose the marketplace category this subcategory belongs to.',
            'form.parent_id.integer' => 'Choose one of the listed marketplace categories.',
            'form.parent_id.exists' => 'Choose one of the listed marketplace categories.',
            'form.parent_id.prohibited' => 'A marketplace category cannot belong to another category.',
            'form.business_type.required' => 'Choose Product, Food or Service for this marketplace category.',
            'form.business_type.in' => 'Choose Product, Food or Service.',
            'form.business_type.prohibited' => 'A subcategory takes its business type from its marketplace category.',
            'form.name.required' => "Give this {$this->level->noun()} a name.",
            'form.name.max' => 'Keep the name to 120 characters or fewer.',
            'form.sort_order.required' => 'Enter a sort order. Use 0 to put it first.',
            'form.sort_order.integer' => 'The sort order must be a whole number.',
            'form.sort_order.min' => 'The sort order cannot be negative.',
            'form.default_gst_rate_id.exists' => 'Choose one of the listed GST rates.',
            'form.default_gst_rate_id.prohibited' => 'A subcategory takes its GST rate from its marketplace category.',
            ...$this->imageMessages(),
        ];
    }

    /**
     * 'prohibited' lets an empty value through, and an empty GST key would wipe
     * a rate saved earlier on a subcategory. Without the key it is left alone.
     */
    private function categoryData(): CategoryData
    {
        return CategoryData::fromArray(
            $this->level->isSubcategory() ? Arr::except($this->form, 'default_gst_rate_id') : $this->form,
        );
    }

    protected function persist(): ?string
    {
        try {
            if ($this->categoryId === null) {
                $record = app(CreateCategoryAction::class)->handle($this->categoryData());
                session()->flash('success', "\"{$record->name}\" was created.");
            } else {
                $record = app(CatalogRepositoryContract::class)->findCategory($this->categoryId);
                abort_if($record === null, 404);
                app(UpdateCategoryAction::class)->handle($record, $this->categoryData());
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

        return route('admin.'.$this->level->routeName('index'));
    }
}
