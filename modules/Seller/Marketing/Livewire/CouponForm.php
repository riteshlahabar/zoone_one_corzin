<?php

declare(strict_types=1);

namespace Modules\Seller\Marketing\Livewire;

use App\Actions\Coupon\Data\CouponData;
use App\Actions\Coupon\SaveCouponAction;
use App\Coupon\CouponRules;
use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Livewire\Concerns\HandlesCouponImage;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;

/**
 * Marketing → Coupons → new / edit. The store is CurrentStore; an edited
 * coupon is loaded through findForSeller(), so another store's id is a 404
 * on mount and again on save.
 */
#[Layout('cuba.layouts.master')]
final class CouponForm extends ResourceForm
{
    use HandlesCouponImage, StaysOnItsStore;

    #[Locked]
    public ?int $couponId = null;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $now = IstDate::now()->startOfHour();
            $this->fillForm([
                'type' => CouponType::Percent->value,
                'applies_to' => CouponAppliesTo::Both->value,
                'starts_at' => IstDate::forInput($now, true),
                'ends_at' => IstDate::forInput($now->addDays(30), true),
                'per_customer_limit' => 1,
                'is_active' => true,
            ]);
            $this->loadImage(null);

            return;
        }

        $coupon = $this->ownCoupon($id);
        $this->couponId = (int) $coupon->id;
        $this->fillForm($this->valuesOf($coupon));
        $this->loadImage($coupon);
    }

    /** Codes are stored upper-case; normalise as the seller types. A new image cancels Remove. */
    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'code') {
            $this->form['code'] = strtoupper(trim((string) $value));
        }

        if ($key === 'image') {
            $this->removeImages['image'] = false;
        }
    }

    protected function formConfig(): FormConfig
    {
        $type = CouponType::tryFrom((string) ($this->form['type'] ?? ''));

        return FormConfig::make($this->couponId ? 'Edit coupon' : 'New coupon')
            ->subtitle('You fund the discount: commission is charged on the price after it.')
            ->section('Offer', [
                Field::text('code', 'Coupon Code')->required()->width(4)->placeholder('SAVE50')
                    ->hint('4–20 capital letters and digits. Unique in your store.'),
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
            ->section('Offer image', [$this->imageField()], 'Shown on your offer card and offer page. Without one, your store cover is used.', 'fa-solid fa-image')
            ->section('When and how often', [
                Field::dateTime('starts_at', 'Starts (IST)')->required()->width(6),
                Field::dateTime('ends_at', 'Ends (IST)')->required()->width(6),
                Field::number('usage_limit', 'Total usage limit')->width(4)->step('1')->hint('Blank for unlimited.'),
                Field::number('per_customer_limit', 'Per-customer limit')->required()->width(4)->step('1'),
                Field::checkbox('first_order_only', 'First order at my store only')->width(4),
                Field::checkbox('is_active', 'Active')->width(4)->disabled($this->isBlocked())
                    ->hint($this->isBlocked() ? 'Deactivated by ZooneOne — only ZooneOne can switch it back on.' : 'Customers can use it while active.'),
            ])
            ->submitLabel($this->couponId ? 'Save changes' : 'Create coupon')
            ->cancelRoute('seller.coupon.index');
    }

    protected function rules(): array
    {
        $rules = CouponRules::rules('form.');
        $rules['form.code'][] = Rule::unique('coupons', 'code')
            ->where('seller_id', $this->storeId())
            ->ignore($this->couponId);
        $rules['form.first_order_only'] = ['boolean'];
        $rules['form.is_active'] = ['boolean'];

        return $rules + $this->imageRules();
    }

    protected function validationMessages(): array
    {
        return CouponRules::messages('form.') + $this->imageMessages();
    }

    protected function persist(): ?string
    {
        $existing = $this->couponId === null ? null : $this->ownCoupon($this->couponId);
        $saved = app(SaveCouponAction::class)->handle($this->storeId(), CouponData::fromArray($this->form), $existing);
        $this->saveImage($this->storeId(), $saved);
        session()->flash('success', "Coupon {$saved->code} saved.");

        return route('seller.coupon.index');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->couponId ? 'Edit coupon' : 'New coupon',
            'breadcrumbs' => [['label' => 'Marketing'], ['label' => 'Coupons']],
        ]);
    }

    private function ownCoupon(int $id): Coupon
    {
        return app(CouponRepositoryContract::class)->findForSeller($id, $this->storeId()) ?? abort(404);
    }

    private function isBlocked(): bool
    {
        return $this->couponId !== null && $this->ownCoupon($this->couponId)->isBlocked();
    }

    private function storeId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }

    /** @return array<string, mixed> */
    private function valuesOf(Coupon $coupon): array
    {
        $rupees = fn (?int $paise): string => $paise === null ? '' : Money::fromPaise($paise)->toRupees();

        return [
            'code' => $coupon->code,
            'title' => $coupon->title,
            'type' => $coupon->type->value,
            'applies_to' => $coupon->applies_to->value,
            'percent_off' => $coupon->percent_off,
            'max_discount_rupees' => $rupees($coupon->max_discount_paise),
            'flat_off_rupees' => $rupees($coupon->flat_off_paise),
            'min_order_rupees' => $coupon->min_order_paise > 0 ? $rupees($coupon->min_order_paise) : '',
            'starts_at' => IstDate::forInput($coupon->starts_at, true),
            'ends_at' => IstDate::forInput($coupon->ends_at, true),
            'usage_limit' => $coupon->usage_limit,
            'per_customer_limit' => $coupon->per_customer_limit,
            'first_order_only' => $coupon->first_order_only,
            'is_active' => $coupon->is_active,
        ];
    }
}
