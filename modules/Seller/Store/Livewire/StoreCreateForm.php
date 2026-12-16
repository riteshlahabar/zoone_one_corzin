<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\CreateStoreAction;
use App\Actions\Seller\Data\StoreData;
use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Modules\Seller\Account\AccountKycStatus;
use Modules\Seller\Shell\CurrentStore;

/**
 * Store Management → Add Store (requirements 3, 5).
 *
 * Opens only for an account whose common KYC is approved — otherwise the
 * seller is sent to All Stores, which shows the KYC message; the action
 * checks it again. The business type is chosen here (not at registration),
 * then one or more marketplace categories of that type, the store's name,
 * contact and address. Nothing about KYC, bank or GSTIN is asked again, and
 * there is no commission field: commission is ZooneOne's.
 */
#[Layout('cuba.layouts.master')]
final class StoreCreateForm extends ResourceForm
{
    use Concerns\ManagesOwnStores;

    public function mount(): void
    {
        $account = $this->sellerAccount();

        if (! app(AccountKycStatus::class)->mayCreateStores($account)) {
            session()->flash('warning', app(AccountKycStatus::class)->message(app(AccountKycStatus::class)->of($account)));
            $this->redirectRoute('seller.stores.index', navigate: false);

            return;
        }

        $this->form = [
            'business_type' => array_key_first($this->typeOptions()) ?? '',
            'category_id' => '', 'extra_category_ids' => [], 'store_name' => '',
            'phone' => (string) $account->owner->phone, 'email' => (string) $account->owner->email,
            'address_line' => '', 'address_line_2' => '', 'landmark' => '', 'city' => '', 'state' => '', 'pincode' => '',
            'delivery_type' => DeliveryType::Seller->value, 'fssai' => '',
        ];
    }

    public function updatedFormBusinessType(): void
    {
        // Categories belong to one business type: a new type starts them afresh.
        $this->form['category_id'] = '';
        $this->form['extra_category_ids'] = [];
    }

    protected function formConfig(): FormConfig
    {
        $type = BusinessType::tryFrom((string) ($this->form['business_type'] ?? ''));
        $categories = $type === null ? [] : app(CatalogRepositoryContract::class)->activeCategoryOptions($type);
        $extra = array_diff_key($categories, [(int) ($this->form['category_id'] ?? 0) => true]);

        return FormConfig::make('Add store')
            ->subtitle('Your KYC, bank details and GSTIN are already on your account — they are not asked again. Commission is set by ZooneOne.')
            ->section('Business', [
                Field::select('business_type', 'Business type', $this->typeOptions())->required()->width(4)->live()
                    ->hint('Product, Food or Service. It cannot be changed later.'),
                Field::select('category_id', 'Marketplace category', $categories)->required()->width(4)->live()
                    ->placeholder('Choose a category'),
                Field::multiSelect('extra_category_ids', 'More categories (optional)', $extra)->width(4)->live()
                    ->hint('Other categories of the same business type this store sells in.'),
                Field::view('subcategories_preview', 'Subcategories', 'seller-store::stores.create-subcategories'),
            ], 'What this store sells. Listings are filed under these categories\' subcategories.', 'fa-solid fa-shapes')
            ->section('Store details', [
                Field::text('store_name', 'Store name')->required()->width(4),
                Field::text('phone', 'Store phone')->required()->width(4)->hint('Prefilled from your account; change it if this store has its own.'),
                Field::email('email', 'Store email')->width(4),
                // A service is booked, not delivered: where it happens is set on each service.
                ...($type === BusinessType::Service ? [] : [Field::select('delivery_type', 'How customers get their order', DeliveryType::options())->required()->width(4)]),
                ...($type === BusinessType::Food ? [Field::text('fssai', 'FSSAI licence')->width(4)->hint('Optional, 14 digits. Required by law if you sell food.')] : []),
            ], null, 'fa-solid fa-store')
            ->section('Address', [
                Field::text('address_line', 'Address line 1')->required()->width(12)->placeholder('Shop number, building, street'),
                Field::text('address_line_2', 'Address line 2')->width(6),
                Field::text('landmark', 'Landmark')->width(6),
                Field::text('city', 'City')->required()->width(4),
                Field::select('state', 'State', IndianStates::options())->required()->width(4)->placeholder('Select state / union territory'),
                Field::text('pincode', 'Pincode')->required()->width(4),
            ], null, 'fa-solid fa-location-dot')
            ->submitLabel('Create store')
            ->cancelRoute('seller.stores.index');
    }

    protected function rules(): array
    {
        $type = BusinessType::tryFrom((string) ($this->form['business_type'] ?? ''));
        $categoryIds = array_keys($type === null ? [] : app(CatalogRepositoryContract::class)->activeCategoryOptions($type));

        return [
            'form.business_type' => ['required', Rule::in(array_keys($this->typeOptions()))],
            'form.category_id' => ['required', 'integer', Rule::in($categoryIds)],
            'form.extra_category_ids' => ['array', 'max:10'],
            'form.extra_category_ids.*' => ['integer', Rule::in($categoryIds)],
            'form.store_name' => ['required', 'string', 'max:150'],
            'form.phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'form.email' => ['nullable', 'email', 'max:150'],
            'form.delivery_type' => $type === BusinessType::Service ? ['exclude'] : ['required', Rule::in(DeliveryType::values())],
            'form.fssai' => $type === BusinessType::Food ? ['nullable', 'regex:/^[0-9]{14}$/'] : ['prohibited'],
            'form.address_line' => ['required', 'string', 'max:255'],
            'form.address_line_2' => ['nullable', 'string', 'max:255'],
            'form.landmark' => ['nullable', 'string', 'max:150'],
            'form.city' => ['required', 'string', 'max:80'],
            'form.state' => ['required', 'string', Rule::in(IndianStates::ALL)],
            'form.pincode' => ['required', 'string', Pincode::RULE, Rule::exists('pincodes', 'pincode')],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.business_type.required' => 'Choose Product, Food or Service.',
            'form.business_type.in' => 'Choose one of the listed business types.',
            'form.category_id.required' => 'Choose the marketplace category this store sells in.',
            'form.category_id.in' => 'Choose a category of the chosen business type.',
            'form.extra_category_ids.*.in' => 'Every category must be of the chosen business type.',
            'form.store_name.required' => 'Give this store a name.',
            'form.store_name.max' => 'A store name cannot exceed 150 characters.',
            'form.phone.required' => 'Enter the store\'s phone number.',
            'form.phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.email.email' => 'That does not look like a valid email address.',
            'form.delivery_type.required' => 'Choose how customers get their order: delivery, pickup or both.',
            'form.delivery_type.in' => 'Choose delivery, pickup or both from the list.',
            'form.fssai.regex' => 'An FSSAI licence number is 14 digits.',
            'form.fssai.prohibited' => 'An FSSAI licence is for food stores only.',
            'form.address_line.required' => 'Enter address line 1: shop number, building and street.',
            'form.city.required' => 'Enter the city or district.',
            'form.state.required' => 'Choose the state or union territory.',
            'form.state.in' => 'Choose a state or union territory from the list.',
            'form.pincode.required' => 'Enter the 6-digit pincode.',
            'form.pincode.regex' => Pincode::MESSAGE,
            'form.pincode.exists' => 'That pincode is not in our list yet. Check the 6 digits; if they are right, ask ZooneOne to add it.',
        ];
    }

    protected function persist(): ?string
    {
        try {
            $store = app(CreateStoreAction::class)->handle($this->sellerAccount(), StoreData::fromArray($this->form));
        } catch (InvalidArgumentException $e) {
            $this->addError(match ($e->getCode()) {
                CreateStoreAction::FIELD_CATEGORY => 'form.category_id',
                CreateStoreAction::FIELD_PINCODE => 'form.pincode',
                default => 'form.business_type',
            }, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        app(CurrentStore::class)->select((int) $store->id);
        session()->flash('success', '"'.$store->store_name.'" is created. Add your listings, then publish it.');

        return route('seller.stores.show', ['id' => $store->id]);
    }

    /** @return array<string, string> Business types that have at least one active marketplace category. */
    private function typeOptions(): array
    {
        $live = app(CatalogRepositoryContract::class)->activeCategoryOptions();
        $types = Category::query()->whereKey(array_keys($live))->pluck('business_type')->filter()->unique();

        return collect(BusinessType::cases())
            ->filter(fn (BusinessType $t): bool => $types->contains($t->value) || $types->contains($t))
            ->mapWithKeys(fn (BusinessType $t): array => [$t->value => $t->label()])->all();
    }
}
