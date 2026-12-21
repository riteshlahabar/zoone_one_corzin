<?php

declare(strict_types=1);

namespace Modules\Admin\Coupon\Livewire;

use App\Actions\Coupon\CreateStoreCouponAction;
use App\Actions\Coupon\Data\CouponData;
use App\Coupon\CouponRules;
use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Livewire\Concerns\HandlesCouponImage;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\IstDate;
use App\Support\SellerPanelAccess;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/**
 * Store Coupons → new: an admin creates a coupon for the store they pick.
 * Fields, rules and defaults are those of the seller's own form. Create only;
 * afterwards the seller edits it like any other coupon of theirs.
 */
#[Layout('cuba.layouts.master')]
final class StoreCouponForm extends ResourceForm
{
    use HandlesCouponImage;

    public function mount(): void
    {
        $now = IstDate::now()->startOfHour();

        $this->form = $this->blankForm();
        $this->fillForm([
            'type' => CouponType::Percent->value,
            'applies_to' => CouponAppliesTo::Both->value,
            'starts_at' => IstDate::forInput($now, true),
            'ends_at' => IstDate::forInput($now->addDays(30), true),
            'per_customer_limit' => 1,
            'is_active' => true,
        ]);
    }

    /** Codes are stored upper-case; normalise as the admin types. */
    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'code') {
            $this->form['code'] = strtoupper(trim((string) $value));
        }
    }

    protected function formConfig(): FormConfig
    {
        $type = CouponType::tryFrom((string) ($this->form['type'] ?? ''));

        return FormConfig::make('New store coupon')
            ->subtitle('The store funds the discount, as with a coupon its seller creates: commission is charged on the price after it.')
            ->section('Store', [
                Field::select('seller_id', 'Store', app(CouponRepositoryContract::class)->storeOptions())->required()->width(6)
                    ->placeholder('Choose a store')->searchable('store')->hint('Approved stores only. The coupon works only in this store.'),
            ], null, 'fa-solid fa-store')
            ->section('Offer', [
                Field::text('code', 'Coupon Code')->required()->width(4)->placeholder('SAVE50')
                    ->hint('4–20 capital letters and digits. Unique in the store.'),
                Field::text('title', 'Title')->required()->width(8)->placeholder('₹50 off orders above ₹499'),
                Field::select('type', 'Type', CouponType::options())->required()->width(4)->live(),
                Field::select('applies_to', 'Applies to', CouponAppliesTo::options())->required()->width(4)
                    ->hint('Product baskets, service bookings, or both.'),
                Field::number('percent_off', 'Percent off')->required($type === CouponType::Percent)->width(4)->suffix('%')->step('1')
                    ->hint('Percent coupons only: 1–90.'),
                Field::money('max_discount_rupees', 'Max discount')->required($type === CouponType::Percent)->width(4)->hint('Percent coupons only.'),
                Field::money('flat_off_rupees', 'Flat amount off')->required($type === CouponType::Flat)->width(4)->hint('Flat coupons only.'),
                Field::money('min_order_rupees', 'Minimum order')->width(4)->hint('Item subtotal. Blank for none.'),
            ], null, 'fa-solid fa-percent')
            ->section('Offer image', [$this->imageField()], 'Shown on the offer card and offer page. Without one, the store cover is used.', 'fa-solid fa-image')
            ->section('When and how often', [
                Field::dateTime('starts_at', 'Starts (IST)')->required()->width(6),
                Field::dateTime('ends_at', 'Ends (IST)')->required()->width(6),
                Field::number('usage_limit', 'Total usage limit')->width(4)->step('1')->hint('Blank for unlimited.'),
                Field::number('per_customer_limit', 'Per-customer limit')->required()->width(4)->step('1'),
                Field::checkbox('first_order_only', 'First order at this store only')->width(4),
                Field::checkbox('is_active', 'Active')->width(4)->hint('Customers can use it while active.'),
            ])
            ->submitLabel('Create coupon')
            ->cancelRoute('admin.coupon.index');
    }

    protected function rules(): array
    {
        $rules = ['form.seller_id' => ['bail', 'required', 'integer', $this->storeCanHaveCoupon()]] + CouponRules::rules('form.');
        $rules['form.code'][] = Rule::unique('coupons', 'code')->where('seller_id', (int) ($this->form['seller_id'] ?? 0));
        $rules['form.first_order_only'] = ['boolean'];
        $rules['form.is_active'] = ['boolean'];

        return $rules + $this->imageRules();
    }

    protected function validationMessages(): array
    {
        return [
            'form.seller_id.required' => 'Choose the store this coupon is for.',
            'form.seller_id.integer' => 'Choose a store from the list.',
            'form.code.unique' => 'This store already uses this coupon code. Choose another one.',
        ] + CouponRules::messages('form.') + $this->imageMessages();
    }

    protected function persist(): ?string
    {
        $store = $this->chosenStore($this->form['seller_id']);
        abort_if($store === null, 404);

        $saved = app(CreateStoreCouponAction::class)->handle($store, CouponData::fromArray($this->form), Auth::user());
        $this->saveImage((int) $store->id, $saved);
        session()->flash('success', "Coupon {$saved->code} created for {$store->store_name}.");

        return route('admin.coupon.index');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'New store coupon',
            'breadcrumbs' => [['label' => 'Marketing'], ['label' => 'Seller coupons', 'route' => 'admin.coupon.index'], ['label' => 'New']],
        ]);
    }

    /** The same door the seller passes: approved, with its KYC verified or being checked again. */
    private function storeCanHaveCoupon(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $store = $this->chosenStore($value);

            if ($store === null) {
                $fail('That store no longer exists. Choose another one.');
            } elseif (! app(SellerPanelAccess::class)->allowsStore($store)) {
                $fail('This store cannot have a coupon yet: the store must be approved and its KYC verified.');
            }
        };
    }

    private function chosenStore(mixed $id): ?Seller
    {
        return app(SellerRepositoryContract::class)->find((int) $id);
    }
}
