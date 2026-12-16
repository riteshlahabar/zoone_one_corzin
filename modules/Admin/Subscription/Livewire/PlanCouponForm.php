<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Actions\SubscriptionCoupon\Data\SubscriptionCouponData;
use App\Actions\SubscriptionCoupon\SaveSubscriptionCouponAction;
use App\Enums\CouponType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\SubscriptionCoupon;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/**
 * Create or edit a plan coupon. Only the fields of the chosen type and scope
 * are shown, so a percentage and a flat amount are never both on screen.
 */
#[Layout('cuba.layouts.master')]
final class PlanCouponForm extends ResourceForm
{
    private const BLANK = [
        'code' => '', 'title' => '', 'type' => 'percent', 'percent_off' => '', 'max_discount_rupees' => '', 'flat_off_rupees' => '',
        'plan_scope' => 'all', 'plan_ids' => [], 'starts_on' => '', 'ends_on' => '', 'usage_limit' => '', 'per_seller_limit' => '1', 'is_active' => true,
    ];

    #[Locked]
    public ?int $couponId = null;

    public function mount(?int $id = null): void
    {
        $this->form = self::BLANK;

        if ($id === null) {
            return;
        }

        $coupon = app(SubscriptionCouponRepositoryContract::class)->find($id);
        abort_if($coupon === null, 404);

        $this->couponId = (int) $coupon->id;
        $this->form = $this->valuesOf($coupon);
    }

    protected function formConfig(): FormConfig
    {
        $editing = $this->couponId !== null;

        return FormConfig::make($editing ? 'Edit plan coupon' : 'New plan coupon')
            ->subtitle('A discount ZooneOne gives a seller on a subscription plan. It is not a store coupon: customers never see it.')
            ->section('Coupon', [
                Field::text('code', 'Code')->required()->width(4)->placeholder('PLAN50')
                    ->hint('4 to 20 letters and digits. Sellers type this.'),
                Field::text('title', 'Title')->required()->width(8)->placeholder('Launch offer for new stores'),
                Field::select('type', 'Type', CouponType::options())->required()->width(4)->live(),
                ...$this->amountFields(),
            ], null, 'fa-solid fa-percent')
            ->section('Plans', [
                Field::select('plan_scope', 'Valid for', ['all' => 'All plans', 'chosen' => 'Chosen plans'])->required()->width(4)->live(),
                ...($this->onlyChosenPlans() ? [
                    Field::multiSelect('plan_ids', 'Plans', app(SubscriptionRepositoryContract::class)->planOptions())
                        ->required()->width(8)->placeholder('Choose plans')->searchable('plan'),
                ] : []),
            ], null, 'fa-solid fa-crown')
            ->section('Dates and limits', [
                Field::date('starts_on', 'Start date')->width(6)->hint('First day it can be used (IST). Blank to start now.'),
                Field::date('ends_on', 'End date')->width(6)->hint('Last day it can be used (IST). Blank for no end.'),
                Field::number('usage_limit', 'Total usage limit')->width(6)->step('1')->hint('Across all sellers. Blank for unlimited.'),
                Field::number('per_seller_limit', 'Per-seller usage limit')->required()->width(6)->step('1')
                    ->hint('All stores of one seller share this limit.'),
                Field::checkbox('is_active', 'Active')->width(12)->hint('Untick to stop it. A payment already started keeps its price.'),
            ], null, 'fa-solid fa-calendar-days')
            ->submitLabel($editing ? 'Save changes' : 'Create coupon')
            ->cancelRoute('admin.subscription.coupon.index');
    }

    /** @return list<Field> */
    private function amountFields(): array
    {
        return $this->isFlat()
            ? [Field::money('flat_off_rupees', 'Amount off')->required()->width(4)->hint('Never takes off more than the plan costs.')]
            : [
                Field::number('percent_off', 'Percentage off')->required()->width(4)->suffix('%')->step('1')->hint('1 to 100.'),
                Field::money('max_discount_rupees', 'Maximum discount')->width(4)->hint('Blank for no maximum.'),
            ];
    }

    protected function rules(): array
    {
        $rules = PlanCouponRules::rules('form.');
        $rules['form.code'][] = Rule::unique('subscription_coupons', 'code')->ignore($this->couponId);
        $rules['form.plan_scope'] = ['required', 'in:all,chosen'];
        $rules['form.is_active'] = ['boolean'];

        if ($this->onlyChosenPlans()) {
            $rules['form.plan_ids'] = ['required', 'array'];
            $rules['form.plan_ids.*'] = ['integer', Rule::exists('subscription_plans', 'id')];
        }

        // The other type's fields are off screen, so what they hold is neither checked nor saved.
        foreach ($this->isFlat() ? ['percent_off', 'max_discount_rupees'] : ['flat_off_rupees'] as $hidden) {
            unset($rules["form.{$hidden}"]);
        }

        return $rules;
    }

    protected function validationMessages(): array
    {
        return PlanCouponRules::messages('form.');
    }

    /** Codes are stored in capitals, so "plan50" must not pass as a second PLAN50. */
    protected function prepareForValidation($attributes): array
    {
        $attributes['form']['code'] = $this->form['code'] = strtoupper(trim((string) ($this->form['code'] ?? '')));

        return $attributes;
    }

    protected function persist(): ?string
    {
        $existing = $this->couponId === null ? null : app(SubscriptionCouponRepositoryContract::class)->find($this->couponId);

        if ($this->couponId !== null && $existing === null) {
            $this->addError('form.code', 'This plan coupon no longer exists.');

            return null;
        }

        $saved = app(SaveSubscriptionCouponAction::class)->handle(SubscriptionCouponData::fromArray($this->form), $existing);
        session()->flash('success', "Plan coupon {$saved->code} saved: {$saved->offer}.");

        return route('admin.subscription.coupon.index');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->couponId === null ? 'New plan coupon' : 'Edit plan coupon',
            'breadcrumbs' => [['label' => 'Plan coupons', 'route' => 'admin.subscription.coupon.index'], ['label' => $this->couponId === null ? 'New' : 'Edit']],
        ]);
    }

    private function isFlat(): bool
    {
        return ($this->form['type'] ?? '') === CouponType::Flat->value;
    }

    private function onlyChosenPlans(): bool
    {
        return ($this->form['plan_scope'] ?? '') === 'chosen';
    }

    /** @return array<string, mixed> */
    private function valuesOf(SubscriptionCoupon $coupon): array
    {
        $rupees = fn (?int $paise): string => $paise === null ? '' : Money::fromPaise($paise)->toRupees();

        return [
            'code' => $coupon->code,
            'title' => $coupon->title,
            'type' => $coupon->type->value,
            'percent_off' => (string) $coupon->percent_off,
            'max_discount_rupees' => $rupees($coupon->max_discount_paise),
            'flat_off_rupees' => $rupees($coupon->flat_off_paise),
            'plan_scope' => $coupon->applies_to_all_plans ? 'all' : 'chosen',
            'plan_ids' => $coupon->plans->map(fn ($plan): string => (string) $plan->id)->all(),
            'starts_on' => IstDate::forInput($coupon->starts_on),
            'ends_on' => IstDate::forInput($coupon->ends_on),
            'usage_limit' => (string) $coupon->usage_limit,
            'per_seller_limit' => (string) $coupon->per_seller_limit,
            'is_active' => $coupon->is_active,
        ];
    }
}
