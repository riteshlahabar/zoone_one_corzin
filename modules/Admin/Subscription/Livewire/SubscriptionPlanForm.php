<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/**
 * Create or edit a plan. Editing in place is safe: every store's subscription
 * snapshots the name, price and length it bought.
 */
#[Layout('cuba.layouts.master')]
class SubscriptionPlanForm extends ResourceForm
{
    public ?int $planId = null;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->fillForm(['is_active' => true, 'duration_months' => '1', 'category_ids' => []]);

            return;
        }

        $plan = app(SubscriptionRepositoryContract::class)->findPlan($id);
        abort_if($plan === null, 404);

        $this->planId = $plan->id;
        $this->fillForm([
            'name' => $plan->name,
            'description' => $plan->description ?? '',
            'price_rupees' => $plan->price()->toRupees(),
            'duration_months' => (string) $plan->duration_months,
            'category_ids' => $plan->categories()->pluck('categories.id')->map(fn ($id) => (string) $id)->all(),
            'is_active' => (bool) $plan->is_active,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $editing = $this->planId !== null;

        return FormConfig::make($editing ? 'Edit subscription plan' : 'New subscription plan')
            ->subtitle('Sellers choose a plan before their products can go live. Commission is charged on top, per order.')
            ->section('Plan', [
                Field::text('name', 'Plan name')->required()->width(6)->placeholder('Starter, Growth, Annual…'),
                Field::checkbox('is_active', 'Offered to sellers')->width(6)
                    ->hint('Untick to stop selling it. Stores already on it keep their period.'),
                Field::textarea('description', 'What the seller gets')->rows(4)->fullWidth()
                    ->hint('Shown on the plan card. One benefit per line reads best.'),
            ], null, 'fa-solid fa-crown')
            ->section('Price & length', [
                Field::money('price_rupees', 'Price')->required()->width(6)
                    ->hint('Enter 0 for a free plan. A free plan can be taken once per store.'),
                Field::number('duration_months', 'Length')->required()->width(6)->suffix('months')->step('1')
                    ->hint('1 for monthly, 12 for a year.'),
                Field::multiSelect('category_ids', 'Marketplace categories', app(CatalogRepositoryContract::class)->rootCategoryOptions())
                    ->placeholder('Every category')->searchable('category')
                    ->fullWidth()->hint('The plan is offered to stores whose main category is one of these. Leave empty for every category.'),
            ], null, 'fa-solid fa-indian-rupee-sign')
            ->submitLabel($editing ? 'Save changes' : 'Create plan')
            ->cancelRoute('admin.subscription.plan.index');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:120',
                Rule::unique('subscription_plans', 'name')->ignore($this->planId)],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.price_rupees' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'form.duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'form.category_ids' => ['array'],
            'form.category_ids.*' => ['integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Give the plan a name sellers will recognise, like "Starter".',
            'form.name.max' => 'Keep the plan name under 120 characters.',
            'form.name.unique' => 'A plan with this name already exists. Pick a different name.',
            'form.description.max' => 'Keep the description under 2000 characters.',
            'form.price_rupees.required' => 'Enter the price in rupees, or 0 for a free plan.',
            'form.price_rupees.numeric' => 'The price must be an amount in rupees, like 499.00.',
            'form.price_rupees.min' => 'The price cannot be negative.',
            'form.price_rupees.max' => 'That price is higher than a plan can be.',
            'form.duration_months.required' => 'Enter how many months the plan runs for.',
            'form.duration_months.integer' => 'The length must be a whole number of months.',
            'form.duration_months.min' => 'A plan must run for at least 1 month.',
            'form.duration_months.max' => 'A plan cannot run for more than 120 months.',
            'form.category_ids.*.exists' => 'Choose marketplace categories from the list.',
        ];
    }

    protected function persist(): ?string
    {
        $repo = app(SubscriptionRepositoryContract::class);
        $plan = $this->planId === null ? null : $repo->findPlan($this->planId);

        if ($this->planId !== null && $plan === null) {
            $this->addError('form.name', 'This plan no longer exists.');

            return null;
        }

        $saved = app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray($this->form), $plan);
        session()->flash('success', "\"{$saved->name}\" saved at {$saved->price()->format()} for {$saved->duration_label}.");

        return route('admin.subscription.plan.index');
    }
}
