<?php

declare(strict_types=1);

namespace Modules\Admin\SuperCategory\Livewire;

use App\Actions\Catalog\CreateSuperCategoryAction;
use App\Actions\Catalog\Data\SuperCategoryData;
use App\Actions\Catalog\UpdateSuperCategoryAction;
use App\Enums\SuperCategoryType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/**
 * Menu 1 — edit one of the three typed super-categories (Product, Services,
 * Both). Behaviour columns are not on this form: the DB defaults fill them on
 * create and an update leaves them alone. The slug follows the name.
 */
#[Layout('cuba.layouts.master')]
class SuperCategoryForm extends ResourceForm
{
    public ?int $superCategoryId = null;

    public function mount(?int $id = null): void
    {
        $this->superCategoryId = $id;
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form['is_active'] = true;
            $this->form['sort_order'] = 0;
            $this->form['accent_colour'] = '#7366ff';

            return;
        }

        $record = app(CatalogRepositoryContract::class)->findSuperCategory($id);
        abort_if($record === null, 404);

        $this->fillForm([
            'type' => $record->type?->value ?? '',
            'name' => $record->name,
            'icon' => $record->icon,
            'accent_colour' => $record->accent_colour ?? '#7366ff',
            'sort_order' => (string) $record->sort_order,
            'is_active' => (bool) $record->is_active,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $editing = $this->superCategoryId !== null;

        return FormConfig::make($editing ? 'Edit super category' : 'New super category')
            ->subtitle('There is one super category per type. Categories hang off one of them.')
            ->section('Details', [
                Field::select('type', 'Type', SuperCategoryType::options())->required()->width(4)
                    ->hint('Product sells items, Services takes bookings, Both does either.'),
                Field::text('name', 'Name')->required()->width(4)
                    ->placeholder('Product, Services, Both…'),
                Field::text('icon', 'Icon')->required()->width(4)
                    ->hint('Sprite id from assets/svg/icon-sprite.svg, e.g. widget.'),
                Field::colour('accent_colour', 'Accent colour')->required()->width(4),
                Field::number('sort_order', 'Sort order')->required()->width(4)
                    ->hint('Lower numbers appear first.'),
                Field::checkbox('is_active', 'Active')->width(4)
                    ->hint('Hides the super category without a deploy.'),
            ])
            ->submitLabel($editing ? 'Save changes' : 'Create super category')
            ->cancelRoute('admin.super-category.index');
    }

    protected function rules(): array
    {
        return [
            'form.type' => [
                'required', Rule::enum(SuperCategoryType::class),
                Rule::unique('super_categories', 'type')->ignore($this->superCategoryId),
            ],
            'form.name' => ['required', 'string', 'max:120'],
            'form.icon' => ['required', 'string', 'max:80'],
            'form.accent_colour' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.type.required' => 'Choose whether this is Product, Services or Both.',
            'form.type.enum' => 'Choose Product, Services or Both.',
            'form.type.unique' => 'A super category of this type already exists. Edit that one instead.',
            'form.name.required' => 'Give this super category a name, for example Product.',
            'form.name.max' => 'Keep the name to 120 characters or fewer.',
            'form.icon.required' => 'Pick an icon sprite id so it shows in the sidebar.',
            'form.accent_colour.required' => 'Pick an accent colour.',
            'form.accent_colour.regex' => 'Use a six-digit hex colour, for example #7366ff.',
            'form.sort_order.required' => 'Enter a sort order. Use 0 to put it first.',
            'form.sort_order.integer' => 'The sort order must be a whole number.',
            'form.sort_order.min' => 'The sort order cannot be negative.',
        ];
    }

    protected function persist(): ?string
    {
        $data = SuperCategoryData::fromArray($this->form);

        if ($this->superCategoryId === null) {
            $record = app(CreateSuperCategoryAction::class)->handle($data);
            session()->flash('success', "\"{$record->name}\" was created.");
        } else {
            $record = SuperCategory::query()->findOrFail($this->superCategoryId);
            app(UpdateSuperCategoryAction::class)->handle($record, $data);
            session()->flash('success', "\"{$record->name}\" was updated.");
        }

        return route('admin.super-category.index');
    }
}
