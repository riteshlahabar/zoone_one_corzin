<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreProfileData;
use App\Actions\Seller\UpdateStoreProfileAction;
use App\Enums\BusinessType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use App\Support\DeliveryText;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

/**
 * The store's own identity, licences and address.
 *
 * The fields a seller may not change — slug, vertical, status, commission —
 * are not on this form at all, so there is no field to post and no rule to
 * reject. UpdateStoreProfileAction takes the same narrow view.
 *
 * Only a food store is asked for an FSSAI licence (as on Add Store), and a
 * service store, booked rather than delivered, has no return policy. A field
 * not asked keeps whatever was saved.
 */
final class StoreProfileForm extends StoreSettingsForm
{
    use UsesStoreWords;

    protected function routeName(): string
    {
        return 'seller.store.profile';
    }

    protected function formConfig(): FormConfig
    {
        $orders = $this->takesOrders();

        $config = FormConfig::make('Store profile')
            ->subtitle('Your store URL, category and commission are set by ZooneOne and are not editable here.')
            ->section('Identity', [
                Field::text('store_name', 'Store name')->required()->width(4),
                Field::text('phone', 'Phone')->required()->width(4)
                    ->placeholder('9876543210')
                    ->hint($orders ? 'The number customers and delivery staff are given.' : 'The number customers are given.'),
                Field::email('email', 'Email')->width(4)
                    ->hint('Optional. Used for '.Str::singular($this->words()->orders).' and payout notices.'),
            ])
            ->section('Licences', [
                Field::text('gstin', 'GSTIN (your account — shared by all your stores)')->width(6)
                    ->placeholder('27AAAAA0000A1Z5')
                    ->hint('Optional, 15 characters. Leave blank if you are not registered.'),
                ...($this->sellsFood() ? [Field::text('fssai', 'FSSAI licence')->width(6)
                    ->placeholder('12345678901234')
                    ->hint('Optional, 14 digits. Required by law if you sell food.')] : []),
            ])
            ->section('Address', [
                Field::text('address_line', 'Address line 1')->required()->width(12)
                    ->placeholder('Shop number, building, street'),
                Field::text('address_line_2', 'Address line 2')->width(6)
                    ->placeholder('Area, locality'),
                Field::text('landmark', 'Landmark')->width(6)
                    ->placeholder('Near …'),
                Field::text('city', 'City')->required()->width(4),
                Field::select('state', 'State', IndianStates::options())->required()->width(4)
                    ->placeholder('Select state / union territory'),
                Field::text('pincode', 'Pincode')->required()->width(4)
                    ->placeholder('411001'),
            ])
            ->submitLabel('Save profile')
            ->cancelRoute('seller.dashboard');

        return $orders ? $config->section('Delivery & returns', [
            Field::textarea('return_policy', 'Return & replacement policy')
                ->placeholder('e.g. Fresh produce can be replaced at delivery if damaged. Packaged goods: return unopened within 2 days.')
                ->hint('Shown on every '.$this->words()->product.' page under Delivery & Returns, unless an item has its own policy.'),
        ]) : $config;
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            'store_name' => $store->store_name,
            'phone' => $store->phone,
            'email' => $store->email ?? '',
            'gstin' => $store->gstin ?? '',
            'fssai' => $store->fssai ?? '',
            'address_line' => $store->address_line,
            'address_line_2' => $store->address_line_2 ?? '',
            'landmark' => $store->landmark ?? '',
            'city' => $store->city,
            'state' => IndianStates::canonical((string) $store->state) ?? $store->state,
            'pincode' => $store->pincode,
            'return_policy' => $store->return_policy ?? '',
        ];
    }

    protected function rules(): array
    {
        return [
            'form.store_name' => ['required', 'string', 'max:150'],
            'form.phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'form.email' => ['nullable', 'email', 'max:150'],
            // Case-insensitive on purpose: StoreProfileData uppercases a GSTIN
            // on the way in, so rejecting lowercase would only be rude.
            'form.gstin' => ['nullable', 'string', 'size:15', 'regex:/^[0-9A-Za-z]{15}$/'],
            'form.fssai' => $this->sellsFood() ? ['nullable', 'digits:14'] : ['exclude'],
            'form.address_line' => ['required', 'string', 'max:255'],
            'form.address_line_2' => ['nullable', 'string', 'max:255'],
            'form.landmark' => ['nullable', 'string', 'max:150'],
            'form.city' => ['required', 'string', 'max:80'],
            'form.state' => ['required', 'string', Rule::in(IndianStates::ALL)],
            // One definition of this regex in the app — App\Support\Pincode.
            // The store's pincode is what the customer-side location filter
            // falls back to, so the two must agree on what a pincode is.
            'form.pincode' => ['required', Pincode::RULE],
            'form.return_policy' => $this->takesOrders() ? ['nullable', 'string', 'max:2000'] : ['exclude'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.store_name.required' => 'Please enter the store name customers will see.',
            'form.store_name.max' => 'The store name cannot exceed 150 characters.',
            'form.phone.required' => 'Please enter the phone number for this store.',
            'form.phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.email.email' => 'That does not look like a valid email address.',
            'form.gstin.size' => 'A GSTIN is exactly 15 characters.',
            'form.gstin.regex' => 'A GSTIN holds only letters and digits — no spaces or dashes.',
            'form.fssai.digits' => 'An FSSAI licence number is exactly 14 digits.',
            'form.address_line.required' => 'Please enter address line 1: shop number, building and street.',
            'form.address_line_2.max' => 'Address line 2 cannot exceed 255 characters.',
            'form.landmark.max' => 'A landmark cannot exceed 150 characters.',
            'form.city.required' => 'Please enter the city.',
            'form.state.required' => 'Please choose the state or union territory.',
            'form.state.in' => 'Choose a state or union territory from the list.',
            'form.pincode.required' => 'Please enter the 6-digit pincode.',
            'form.pincode.regex' => Pincode::MESSAGE,
            'form.return_policy.max' => 'Keep the return policy under 2000 characters.',
        ];
    }

    protected function save(Seller $store): void
    {
        app(UpdateStoreProfileAction::class)->handle($store, StoreProfileData::fromArray([
            ...$this->form,
            // Not asked of a service store: the saved values stay as they are.
            ...($this->sellsFood() ? [] : ['fssai' => $store->fssai]),
            ...($this->takesOrders() ? [] : ['return_policy' => $store->return_policy]),
        ]));
    }

    private function sellsFood(): bool
    {
        return $this->store()->businessType() === BusinessType::Food;
    }

    private function takesOrders(): bool
    {
        return DeliveryText::appliesTo($this->store());
    }
}
