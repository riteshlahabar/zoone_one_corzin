<?php

declare(strict_types=1);

namespace Modules\Admin\SuperCategory\Livewire;

use App\Actions\Catalog\CreateSuperCategoryAction;
use App\Actions\Catalog\Data\SuperCategoryData;
use App\Actions\Catalog\UpdateSuperCategoryAction;
use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/** Menu 1 — create and edit a vertical. Full CRUD, no hardcoded list anywhere. */
#[Layout('cuba.layouts.master')]
class SuperCategoryForm extends ResourceForm
{
    public ?int $superCategoryId = null;

    public function mount(?int $id = null): void
    {
        $this->superCategoryId = $id;
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form['handler_key'] = 'generic';
            $this->form['is_active'] = true;
            $this->form['sort_order'] = 0;
            $this->form['min_order_rupees'] = '0.00';

            return;
        }

        $record = app(CatalogRepositoryContract::class)->findSuperCategory($id);
        abort_if($record === null, 404);

        $this->fillForm([
            'name' => $record->name,
            'slug' => $record->slug,
            'icon' => $record->icon,
            'accent_colour' => $record->accent_colour ?? '#7366ff',
            'sort_order' => (string) $record->sort_order,
            'is_active' => (bool) $record->is_active,
            'display_mode' => $record->display_mode->value,
            'delivery_type' => $record->delivery_type->value,
            'requires_prescription' => (bool) $record->requires_prescription,
            'allows_subscription' => (bool) $record->allows_subscription,
            'min_order_rupees' => $record->minOrder()->toRupees(),
            'handler_key' => $record->handler_key,
            'default_commission_slab_id' => (string) ($record->default_commission_slab_id ?? ''),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $catalog = app(CatalogRepositoryContract::class);
        $editing = $this->superCategoryId !== null;

        return FormConfig::make($editing ? 'Edit super category' : 'New super category')
            ->subtitle('A vertical is data. Its behaviour comes from these settings, never from its slug.')
            ->section('Identity', [
                Field::text('name', 'Name')->required()->width(4)
                    ->placeholder('Food, Medicine, Water…'),
                Field::text('slug', 'Slug')->width(4)
                    ->hint('Leave blank to generate it from the name.'),
                Field::text('icon', 'Icon')->required()->width(4)
                    ->hint('Sprite id from assets/svg/icon-sprite.svg, e.g. widget.'),
                Field::colour('accent_colour', 'Accent colour')->width(4),
                Field::number('sort_order', 'Sort order')->required()->width(4)
                    ->hint('Lower numbers appear first.'),
                Field::checkbox('is_active', 'Active')->width(4)
                    ->hint('Hides the vertical without a deploy.'),
            ])
            ->section('Behaviour', [
                Field::select('display_mode', 'Display mode', DisplayMode::options())
                    ->required()->width(6)
                    ->hint('How the storefront lays this vertical out.'),
                Field::select('delivery_type', 'Delivery type', DeliveryType::options())
                    ->required()->width(6),
                Field::money('min_order_rupees', 'Minimum order')->required()->width(4)
                    ->hint('Stored as integer paise.'),
                Field::text('handler_key', 'Handler key')->required()->width(4)
                    ->hint('Resolves to a FulfilmentStrategy. Leave as generic unless this vertical needs its own code.'),
                Field::select(
                    'default_commission_slab_id',
                    'Default commission slab',
                    $catalog->commissionSlabOptions(),
                )->required()->width(4),
                Field::checkbox('requires_prescription', 'Requires prescription')->width(6),
                Field::checkbox('allows_subscription', 'Allows subscription')->width(6),
            ])
            ->submitLabel($editing ? 'Save changes' : 'Create super category')
            ->cancelRoute('admin.super-category.index');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:120'],
            'form.slug' => [
                'nullable', 'string', 'max:140', 'alpha_dash',
                Rule::unique('super_categories', 'slug')->ignore($this->superCategoryId),
            ],
            'form.icon' => ['required', 'string', 'max:80'],
            'form.accent_colour' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'form.is_active' => ['boolean'],
            'form.display_mode' => ['required', Rule::enum(DisplayMode::class)],
            'form.delivery_type' => ['required', Rule::enum(DeliveryType::class)],
            'form.min_order_rupees' => ['required', 'numeric', 'min:0', 'max:999999'],
            'form.handler_key' => ['required', 'string', 'max:60', 'alpha_dash'],
            'form.default_commission_slab_id' => ['required', 'integer', 'exists:commission_slabs,id'],
            'form.requires_prescription' => ['boolean'],
            'form.allows_subscription' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Give this vertical a name, for example Food or Medicine.',
            'form.icon.required' => 'Pick an icon sprite id so the vertical shows in the sidebar.',
            'form.slug.unique' => 'Another super category already uses this slug.',
            'form.slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'form.accent_colour.regex' => 'Use a six-digit hex colour, for example #7366ff.',
            'form.sort_order.required' => 'Enter a sort order. Use 0 to put it first.',
            'form.display_mode.required' => 'Choose how the storefront should lay this vertical out.',
            'form.delivery_type.required' => 'Choose who fulfils an order in this vertical.',
            'form.min_order_rupees.required' => 'Enter a minimum order value, or 0 for none.',
            'form.min_order_rupees.numeric' => 'The minimum order must be an amount in rupees, like 149.50.',
            'form.handler_key.required' => 'Enter a handler key. Use generic unless this vertical needs its own rules.',
            'form.default_commission_slab_id.required' => 'Choose the commission slab this vertical defaults to.',
            'form.default_commission_slab_id.exists' => 'That commission slab no longer exists.',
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

    /** Shown in the hint under the money field, so the paise rule is visible. */
    public function minOrderPreview(): string
    {
        return Money::fromRupees($this->form['min_order_rupees'] ?? 0)->format();
    }
}
