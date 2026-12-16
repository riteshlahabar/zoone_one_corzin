<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire\Concerns;

use App\Actions\SubscriptionCoupon\Data\SubscriptionCouponData;
use App\Actions\SubscriptionCoupon\SaveSubscriptionCouponAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\IstDate;
use Closure;
use Modules\Admin\Subscription\Livewire\PlanCouponRules;

/**
 * Import of the plan coupon list. A row whose code exists updates that coupon.
 * Plans are written by name, separated by semicolons; blank means all plans.
 */
trait ImportsPlanCoupons
{
    use WithCrudImport;

    private function withImport(TableConfig $config): TableConfig
    {
        return $config
            ->importable([
                'code', 'title', 'type', 'percent_off', 'max_discount_rupees', 'flat_off_rupees', 'plans',
                'starts_on', 'ends_on', 'usage_limit', 'per_seller_limit', 'is_active',
            ])
            ->importSample(fn (): array => $this->sampleCoupons())
            ->importNotes([
                'code' => 'Code sellers type: 4 to 20 letters and digits. An existing code updates that coupon.',
                'plans' => 'Plan names separated by a semicolon (;). Blank means all plans.',
                'starts_on' => 'First day, dd-mm-yyyy (IST). Blank to start now.',
                'ends_on' => 'Last day, dd-mm-yyyy (IST). Blank for no end.',
            ]);
    }

    protected function importRules(): array
    {
        return PlanCouponRules::rules('', PlanCouponRules::IMPORT_DATE) + [
            'plans' => ['nullable', 'string', $this->namesKnownPlans()],
            'is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    protected function importMessages(): array
    {
        return PlanCouponRules::messages() + ['is_active.in' => 'Active must be yes or no.'];
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $repo = app(SubscriptionCouponRepositoryContract::class);
        $save = app(SaveSubscriptionCouponAction::class);
        $known = $this->planIdsByName();

        foreach ($rows as $row) {
            $planIds = array_values(array_intersect_key($known, array_flip($this->planNames($row['plans'] ?? null))));
            $data = SubscriptionCouponData::fromArray([
                ...$row,
                'plan_scope' => $planIds === [] ? 'all' : 'chosen',
                'plan_ids' => $planIds,
                'is_active' => ! in_array(strtolower((string) ($row['is_active'] ?? '')), ['0', 'no', 'false'], true),
            ]);
            $save->handle($data, $repo->findByCode($data->code));
        }

        return count($rows);
    }

    private function namesKnownPlans(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $unknown = array_diff($this->planNames($value), array_keys($this->planIdsByName()));

            if ($unknown !== []) {
                $fail('No subscription plan is called "'.implode('", "', $unknown).'".');
            }
        };
    }

    /** @return list<string> in small letters; empty for all plans */
    private function planNames(mixed $cell): array
    {
        $names = array_map(fn (string $name): string => mb_strtolower(trim($name)), explode(';', (string) $cell));
        $names = array_values(array_filter($names, fn (string $name): bool => $name !== ''));

        return $names === ['all plans'] ? [] : $names;
    }

    /** @return array<string, int> */
    private function planIdsByName(): array
    {
        $ids = [];

        foreach (app(SubscriptionRepositoryContract::class)->planOptions() as $id => $name) {
            $ids[mb_strtolower(trim($name))] = (int) $id;
        }

        return $ids;
    }

    /** @return list<array<string, string>> Two valid coupons, dated from today. */
    private function sampleCoupons(): array
    {
        $dates = ['starts_on' => IstDate::date(IstDate::today()), 'ends_on' => IstDate::date(IstDate::today()->addDays(30))];

        return [
            ['code' => 'PLAN50', 'title' => 'Half price launch offer', 'type' => 'percent', 'percent_off' => '50', 'max_discount_rupees' => '500',
                'usage_limit' => '100', 'per_seller_limit' => '1', 'is_active' => 'yes', ...$dates],
            ['code' => 'WELCOME200', 'title' => 'Rs 200 off any plan', 'type' => 'flat', 'flat_off_rupees' => '200',
                'per_seller_limit' => '1', 'is_active' => 'yes', ...$dates],
        ];
    }
}
