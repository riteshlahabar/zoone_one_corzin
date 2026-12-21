<?php

declare(strict_types=1);

namespace Modules\Admin\SellingUnit\Livewire;

use App\Actions\SellingUnit\SaveSellingUnitAction;
use App\Enums\SellingUnitUse;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\SellingUnitRepositoryContract;
use Closure;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

#[Layout('cuba.layouts.master')]
final class SellingUnitForm extends ResourceForm
{
    #[Locked]
    public ?int $unitId = null;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->fillForm(['is_active' => true]);

            return;
        }

        $unit = app(SellingUnitRepositoryContract::class)->find($id) ?? abort(404);
        $this->unitId = (int) $unit->id;
        $this->fillForm([
            'name' => $unit->name,
            'short_name' => $unit->short_name,
            'used_for' => $unit->used_for->value,
            'is_active' => (bool) $unit->is_active,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->unitId ? 'Edit selling unit' : 'New selling unit')
            ->subtitle('Sellers enter a quantity and pick a unit; customers read both, such as 500 g.')
            ->section('Unit', [
                Field::text('name', 'Name')->required()->width(6)->placeholder('Kilogram'),
                Field::text('short_name', 'Short name')->required()->width(6)->placeholder('kg')
                    ->hint('Shown after the quantity: 1 kg. If you change it, items and orders already saved keep their old text; the new one is used when a seller next picks this unit or changes the quantity.'),
                Field::select('used_for', 'Used for', SellingUnitUse::options())->required()->width(6)->placeholder('Choose…')
                    ->hint('Which sellers can pick it.'),
                Field::checkbox('is_active', 'Active')->width(6)
                    ->hint('When off, sellers cannot newly pick it. Items that use it keep it.'),
            ], null, 'fa-solid fa-scale-balanced')
            ->submitLabel($this->unitId ? 'Save changes' : 'Create unit')
            ->cancelRoute('admin.selling-unit.index');
    }

    protected function rules(): array
    {
        $rules = SellingUnitRules::rules('form.');
        $rules['form.short_name'][] = function (string $attribute, mixed $value, Closure $fail): void {
            $same = app(SellingUnitRepositoryContract::class)->findByShortName((string) $value);

            if ($same !== null && (int) $same->id !== $this->unitId) {
                $fail("The unit \"{$same->name}\" already has this short name.");
            }
        };

        return $rules + ['form.is_active' => ['boolean']];
    }

    protected function validationMessages(): array
    {
        return SellingUnitRules::messages('form.');
    }

    protected function persist(): ?string
    {
        $unit = $this->unitId === null ? null : app(SellingUnitRepositoryContract::class)->find($this->unitId);

        if ($this->unitId !== null && $unit === null) {
            session()->flash('error', 'That selling unit no longer exists.');

            return route('admin.selling-unit.index');
        }

        $saved = app(SaveSellingUnitAction::class)->handle(
            (string) $this->form['name'],
            (string) $this->form['short_name'],
            SellingUnitUse::fromInput((string) $this->form['used_for']),
            (bool) ($this->form['is_active'] ?? false),
            $unit,
        );
        session()->flash('success', "\"{$saved->name}\" ({$saved->short_name}) saved.");

        return route('admin.selling-unit.index');
    }
}
