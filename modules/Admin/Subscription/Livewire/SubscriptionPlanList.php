<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\DeleteSubscriptionPlanAction;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * The plans a store can buy, beside commission. Sellers see the active ones on
 * their Subscription screen, and are sent there when they publish a product
 * without a running plan.
 */
#[Layout('cuba.layouts.master')]
class SubscriptionPlanList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(SubscriptionRepositoryContract::class)->planQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Subscription plans')
            ->columns([
                Column::text('name', 'Plan')->sortable()->searchable(),
                Column::money('price_paise', 'Price')->sortable(),
                Column::text('duration_label', 'Length')->sortable('duration_months'),
                Column::number('subscriptions_count', 'Stores sold')->sortable(),
                Column::boolean('is_active', 'Offered')->sortable(),
                Column::date('created_at', 'Created')->sortable(),
            ])
            ->filters([Filter::boolean('is_active', 'Offered')])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    'Delete this plan?',
                    'A plan any store has subscribed to cannot be deleted. Stop offering it instead — the history stays readable.',
                    'Delete',
                ),
            ])
            ->defaultSort('price_paise', 'asc')
            ->searchPlaceholder('Plan name…')
            ->emptyMessage('No plans yet. Until one is offered, sellers publish without a subscription.')
            ->createButton('New plan', 'admin.subscription.plan.create')
            ->exportAs('subscription-plans')
            ->importable(['name', 'description', 'price_rupees', 'duration_months', 'is_active'])
            ->importSample(
                ['name' => 'Monthly Starter', 'description' => 'List up to 100 items for a month.', 'price_rupees' => '499', 'duration_months' => '1', 'is_active' => 'yes'],
                ['name' => 'Yearly Growth', 'description' => 'Unlimited listings for a full year.', 'price_rupees' => '4999.00', 'duration_months' => '12', 'is_active' => 'yes'],
            )
            ->importNotes(['name' => 'A row whose name already exists updates that plan.', 'duration_months' => 'Plan length in months.']);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $plan = app(SubscriptionRepositoryContract::class)->findPlan($id);

        if ($plan === null) {
            session()->flash('error', 'That plan no longer exists.');

            return;
        }

        $key === 'edit'
            ? $this->redirectRoute('admin.subscription.plan.edit', ['id' => $plan->id], navigate: true)
            : $this->deletePlan($plan);
    }

    private function deletePlan(SubscriptionPlan $plan): void
    {
        try {
            app(DeleteSubscriptionPlanAction::class)->handle($plan);
            session()->flash('success', "\"{$plan->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    protected function importRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_rupees' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'name.required' => 'Every row needs a plan name.',
            'price_rupees.required' => 'Every row needs a price in rupees (0 for a free plan).',
            'price_rupees.numeric' => 'The price must be a number, such as 499 or 499.00.',
            'duration_months.required' => 'Every row needs the plan length in months.',
            'duration_months.integer' => 'The plan length must be a whole number of months, such as 1.',
            'duration_months.max' => 'A plan cannot be longer than 120 months.',
        ];
    }

    /**
     * A row whose name matches an existing plan updates it, so a file can be
     * exported, edited and imported back.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function persistImportRows(array $rows): int
    {
        $action = app(SaveSubscriptionPlanAction::class);
        $written = 0;

        foreach ($rows as $row) {
            $existing = SubscriptionPlan::query()->where('name', trim((string) $row['name']))->first();

            $action->handle(SubscriptionPlanData::fromArray([
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'price_rupees' => $row['price_rupees'],
                'duration_months' => $row['duration_months'],
                'is_active' => $this->truthy($row['is_active'] ?? '1'),
            ]), $existing);

            $written++;
        }

        return $written;
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true'], true);
    }
}
