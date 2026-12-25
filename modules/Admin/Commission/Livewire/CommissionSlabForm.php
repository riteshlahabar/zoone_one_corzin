<?php

declare(strict_types=1);

namespace Modules\Admin\Commission\Livewire;

use App\Actions\Commission\CreateCommissionSlabAction;
use App\Actions\Commission\Data\CommissionSlabData;
use App\Actions\Commission\UpdateCommissionSlabAction;
use App\Enums\BusinessType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Category;
use App\Models\CommissionSlab;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/**
 * Menu 6 — create and edit a **shared** commission slab.
 *
 * Editing one in place is safe only because OrderLine snapshots the rate it
 * charged, so no past order is repriced. An override never reaches this screen:
 * the list routes one to the per-seller form, and UpdateCommissionSlabAction
 * refuses it outright if anything else tries.
 *
 * Two window rules the validator cannot phrase as a field rule live in
 * ChecksTheEffectiveWindow: a window that closes before it opens is refused,
 * and one overlapping a live slab on the same vertical is reported back to the
 * operator before it is written.
 */
#[Layout('cuba.layouts.master')]
class CommissionSlabForm extends ResourceForm
{
    use Concerns\ChecksTheEffectiveWindow;

    public ?int $slabId = null;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->fillForm([
                'is_active' => true,
                'flat_fee_rupees' => '0.00',
                'effective_from' => IstDate::today()->format(IstDate::INPUT_DATE),
            ]);

            return;
        }

        $slab = app(CommissionRepositoryContract::class)->find($id);
        abort_if($slab === null, 404);

        // An override has a different editor and a different Action. Sending it
        // back rather than drawing a form that cannot save is the honest answer.
        if ($slab->isSellerOverride()) {
            $this->redirectRoute('admin.seller.commission', ['id' => $slab->seller_id], navigate: true);

            return;
        }

        $this->slabId = $slab->id;

        $this->fillForm([
            'name' => $slab->name,
            'business_type' => (string) ($slab->business_type?->value ?? ''),
            'category_id' => (string) ($slab->category_id ?? ''),
            'rate_percent' => number_format($slab->rate_bps / 100, 2, '.', ''),
            'flat_fee_rupees' => $slab->flatFee()->toRupees(),
            'effective_from' => IstDate::forInput($slab->effective_from),
            'effective_to' => IstDate::forInput($slab->effective_to),
            'is_active' => (bool) $slab->is_active,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $editing = $this->slabId !== null;

        return FormConfig::make($editing ? 'Edit commission slab' : 'New commission slab')
            ->subtitle('A shared slab is the default commission of its business type (or of every type). Per-seller rates are overrides, set from the store itself.')
            ->section('Identity', [
                Field::text('name', 'Slab name')->required()->width(6)
                    ->placeholder('Food standard, Medicine launch rate…')
                    ->hint('What an operator will look for in the list.'),
                Field::select(
                    'business_type',
                    'Business type',
                    app(CatalogRepositoryContract::class)->businessTypeOptions(),
                )->width(6)->placeholder('Every business type')
                    ->hint('Product, Food, Service or Lodging default. Leave as Every business type for the platform-wide default.'),
                Field::select(
                    'category_id',
                    'Marketplace category',
                    app(CatalogRepositoryContract::class)->rootCategoryOptions(),
                )->width(6)->placeholder('No category — a default slab')->searchable('category')
                    ->hint('A rate for one marketplace category, e.g. Electronics 5%. Used before the business-type and platform defaults; a store override still comes first.'),
            ])
            ->section('The charge', [
                Field::number('rate_percent', 'Commission rate')->required()->width(4)
                    ->suffix('%')->step('0.01')->placeholder('10.00')
                    ->hint('A percentage of each sale, with up to two decimals, such as 10 or 7.50.'),
                Field::money('flat_fee_rupees', 'Flat fee per order')->required()->width(4)
                    ->hint('Charged on top of the rate. Enter 0 for none.'),
                Field::checkbox('is_active', 'Active')->width(4)
                    ->hint('Deactivate rather than delete — the history stays readable.'),
            ])
            ->section('Effective dates', [
                Field::date('effective_from', 'Effective from')->required()->width(4)
                    ->hint('The first day this slab may be charged on.'),
                Field::date('effective_to', 'Effective to')->width(4)
                    ->hint('Leave blank for a slab with no end date.'),
                Field::view('window', 'Overlap', 'admin::commission.window'),
            ])
            ->submitLabel($editing ? 'Save changes' : 'Create slab')
            ->cancelRoute('admin.commission.index');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:120'],
            'form.business_type' => ['nullable', 'in:'.implode(',', BusinessType::values())],
            'form.category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'form.rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'form.flat_fee_rupees' => ['required', 'numeric', 'min:0', 'max:999999'],
            'form.effective_from' => ['required', 'date_format:Y-m-d'],
            'form.effective_to' => ['nullable', 'date_format:Y-m-d'],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Give this slab a name an operator will recognise, like "Food standard".',
            'form.name.max' => 'Keep the slab name under 120 characters.',
            'form.business_type.in' => 'Choose Product, Food, Service or Lodging.',
            'form.category_id.exists' => 'Choose a marketplace category from the list.',
            'form.rate_percent.required' => 'Enter the commission rate as a percentage, for example 10.00.',
            'form.rate_percent.numeric' => 'The commission rate must be a percentage, for example 12.5.',
            'form.rate_percent.max' => 'A commission rate above 100% would charge more than the order is worth.',
            'form.flat_fee_rupees.required' => 'Enter a flat fee in rupees, or 0 if there is none.',
            'form.flat_fee_rupees.numeric' => 'The flat fee must be an amount in rupees, like 5.00.',
            'form.effective_from.required' => 'Choose the first day this slab may be charged on.',
            'form.effective_from.date_format' => 'Pick the start date from the calendar.',
            'form.effective_to.date_format' => 'Pick the end date from the calendar, or leave it blank.',
        ];
    }

    protected function persist(): ?string
    {
        $form = $this->form;

        // A category commission belongs to its category's business type.
        if ((int) ($form['category_id'] ?? 0) > 0) {
            $form['business_type'] = (string) (Category::query()->find((int) $form['category_id'])?->business_type?->value ?? '');
        }

        $data = CommissionSlabData::fromArray($form);

        if (! $this->windowIsSane($data)) {
            return null;
        }

        if ($this->slabId === null) {
            $slab = app(CreateCommissionSlabAction::class)->handle($data);
            session()->flash('success', "\"{$slab->name}\" was created at {$slab->ratePercent()}.");

            return route('admin.commission.index');
        }

        $slab = app(CommissionRepositoryContract::class)->find($this->slabId);

        if ($slab === null) {
            $this->addError('form.name', 'This slab no longer exists.');

            return null;
        }

        $slab = app(UpdateCommissionSlabAction::class)->handle($slab, $data);
        session()->flash('success', "\"{$slab->name}\" now charges {$slab->ratePercent()}.");

        return route('admin.commission.index');
    }

    /**
     * Live shared slabs this window runs into, read by the window partial so
     * the operator sees the clash before pressing save as well as after.
     *
     * @return Collection<int, CommissionSlab>
     */
    public function overlaps(): Collection
    {
        $from = trim((string) ($this->form['effective_from'] ?? ''));

        if ($from === '') {
            return collect();
        }

        return app(CommissionRepositoryContract::class)->overlappingSharedSlabs(
            ignore: $this->slabId,
            businessType: $this->businessType(),
            from: $from,
            to: $this->blankToNull($this->form['effective_to'] ?? null),
            categoryId: (int) ($this->form['category_id'] ?? 0) > 0 ? (int) $this->form['category_id'] : null,
        );
    }

    private function businessType(): ?string
    {
        $value = (string) ($this->form['business_type'] ?? '');

        return $value === '' ? null : $value;
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return ($value === null || $value === '') ? null : (string) $value;
    }
}
