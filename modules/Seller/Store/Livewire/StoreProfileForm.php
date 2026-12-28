<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreProfileData;
use App\Actions\Seller\UpdateStoreProfileAction;
use App\Enums\BusinessType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use Illuminate\Support\Facades\DB;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Account\Livewire\Concerns\EditsOwnDetails;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

/**
 * My store → Profile: the owner's own details, the shop's name, contact and
 * licences, its full address, its pin on the map and how customers get their
 * order. Where it sells is Delivery / Service Areas, a screen of its own.
 *
 * The fields a seller may not change — slug, vertical, status, commission —
 * are not on this form at all, so there is no field to post and no rule to
 * reject. UpdateStoreProfileAction takes the same narrow view.
 *
 * A staff user with the Shop settings permission opens this page too. The
 * owner's details and the licences are neither shown to it nor taken from it.
 *
 * Only a food store is asked for an FSSAI licence (as on Add Store), and a
 * service store, booked rather than delivered, has no return policy. A field
 * not asked keeps whatever was saved.
 */
final class StoreProfileForm extends StoreSettingsForm
{
    use Concerns\ChoosesFulfilment, Concerns\EditsStoreAddress, Concerns\PlacesTheShop, EditsOwnDetails, UsesStoreWords;

    public function mount(): void
    {
        parent::mount();

        // Drawn by the map field, so not fields of the form's own.
        $this->form = [...$this->form, ...$this->locationValues($this->store())];
    }

    public function submit(): mixed
    {
        if ($this->ownerEdits()) {
            $this->tidyOwnDetails();
        }

        return parent::submit();
    }

    protected function routeName(): string
    {
        return 'seller.store.profile';
    }

    protected function formConfig(): FormConfig
    {
        $owner = $this->ownerEdits();
        $config = FormConfig::make('Store profile')
            ->subtitle('Your store URL, category and commission are set by ZooneOne and are not editable here.');

        if ($owner) {
            $config->section('Your details', $this->ownDetailsFields(), 'Your own name and login. Customers do not see these.', 'fa-solid fa-user');
        }

        $config->section('Shop details', [
            Field::text('store_name', 'Store name')->required()->width(4),
            Field::text('phone', 'Shop phone number')->required()->width(4)->placeholder('9876543210')
                ->hint($this->takesOrders() ? 'The number customers and delivery staff are given.' : 'The number customers are given.'),
            Field::email('email', 'Shop email')->width(4)->hint('Optional. Customers see it on your shop page.'),
        ], null, 'fa-solid fa-store');

        if ($owner) {
            $config->section('Licences', [
                Field::text('gstin', 'GSTIN (your account — shared by all your stores)')->width(6)
                    ->placeholder('27AAAAA0000A1Z5')
                    ->hint('Optional, 15 characters. Leave blank if you are not registered.'),
                ...($this->sellsFood() ? [Field::text('fssai', 'FSSAI licence')->width(6)
                    ->placeholder('12345678901234')
                    ->hint('Optional, 14 digits. Required by law if you sell food.')] : []),
            ], null, 'fa-solid fa-file-shield');
        }

        $config->section('Shop address', $this->addressFields(), null, 'fa-solid fa-location-dot')
            ->section('Shop location', [$this->locationField()], 'Customers use this pin to find your shop and get directions.', 'fa-solid fa-map-location-dot');

        if ($this->takesOrders()) {
            $config->section('How does the customer get the order?', $this->fulfilmentFields(), 'Keep at least one on. With pickup only, customers in your city see your shop and Delivery Areas is not needed.', 'fa-solid fa-truck-fast');
        }

        if ($this->takesOrders()) {
            $config->section('Returns', [
                Field::textarea('return_policy', 'Return & replacement policy')
                    ->placeholder('e.g. Fresh produce can be replaced at delivery if damaged. Packaged goods: return unopened within 2 days.')
                    ->hint('Shown on every '.$this->words()->product.' page under Delivery & Returns, unless an item has its own policy.'),
            ], null, 'fa-solid fa-rotate-left');
        }

        return $config
            ->submitLabel('Save profile')
            ->cancelRoute('seller.dashboard');
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            ...($this->ownerEdits() ? [...$this->ownDetailsValues(), 'gstin' => $store->gstin ?? '', 'fssai' => $store->fssai ?? ''] : []),
            'store_name' => $store->store_name,
            'phone' => $store->phone,
            'email' => $store->email ?? '',
            ...$this->addressValues($store),
            ...($this->takesOrders() ? $this->fulfilmentValues($store) : []),
            'return_policy' => $store->return_policy ?? '',
        ];
    }

    protected function rules(): array
    {
        return [
            ...($this->ownerEdits() ? [
                ...$this->ownDetailsRules(),
                // Case-insensitive on purpose: StoreProfileData uppercases a GSTIN
                // on the way in, so rejecting lowercase would only be rude.
                'form.gstin' => ['nullable', 'string', 'size:15', 'regex:/^[0-9A-Za-z]{15}$/'],
                'form.fssai' => $this->sellsFood() ? ['nullable', 'digits:14'] : ['exclude'],
            ] : []),
            'form.store_name' => ['required', 'string', 'max:150'],
            'form.phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'form.email' => ['nullable', 'email', 'max:150'],
            ...$this->addressRules(),
            ...$this->locationRules(),
            ...($this->takesOrders() ? $this->fulfilmentRules() : []),
            'form.return_policy' => $this->takesOrders() ? ['nullable', 'string', 'max:2000'] : ['exclude'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            ...$this->ownDetailsMessages(),
            ...$this->addressMessages(),
            ...$this->locationMessages(),
            ...$this->fulfilmentMessages(),
            'form.store_name.required' => 'Please enter the store name customers will see.',
            'form.store_name.max' => 'The store name cannot exceed 150 characters.',
            'form.phone.required' => 'Please enter the phone number for this shop.',
            'form.phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.email.email' => 'That does not look like a valid email address.',
            'form.gstin.size' => 'A GSTIN is exactly 15 characters.',
            'form.gstin.regex' => 'A GSTIN holds only letters and digits — no spaces or dashes.',
            'form.fssai.digits' => 'An FSSAI licence number is exactly 14 digits.',
            'form.return_policy.max' => 'Keep the return policy under 2000 characters.',
        ];
    }

    protected function save(Seller $store): void
    {
        $owner = $this->ownerEdits();
        // Whatever a staff user posts, or a service store still holds, is replaced by what is stored.
        $kept = [
            ...($owner ? [] : ['gstin' => $store->gstin, 'fssai' => $store->fssai]),
            ...($this->takesOrders() ? [] : [...$this->fulfilmentValues($store), 'return_policy' => $store->return_policy]),
            ...($this->sellsFood() ? [] : ['fssai' => $store->fssai]),
        ];

        DB::transaction(function () use ($store, $owner, $kept): void {
            if ($owner) {
                $this->saveOwnDetails();
            }

            app(UpdateStoreProfileAction::class)->handle($store, StoreProfileData::fromArray([...$this->form, ...$kept]));
        });
    }

    private function sellsFood(): bool
    {
        return $this->store()->businessType() === BusinessType::Food;
    }

    /** The owner's login, and GSTIN and FSSAI, the account's KYC details, are only its owner's to see and change. */
    private function ownerEdits(): bool
    {
        return app(PanelGate::class)->isOwner();
    }
}
