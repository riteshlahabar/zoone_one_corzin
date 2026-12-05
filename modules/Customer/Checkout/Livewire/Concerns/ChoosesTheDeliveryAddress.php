<?php

declare(strict_types=1);

namespace Modules\Customer\Checkout\Livewire\Concerns;

use App\Actions\Customer\Data\AddressData;
use App\Actions\Customer\SaveAddressAction;
use App\Actions\Customer\SetDefaultAddressAction;
use App\Models\Address;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where this order goes: picking a saved address, and adding one without
 * leaving checkout.
 *
 * Every lookup goes through AddressRepository::findForCustomer(), which filters
 * on customer_id, so an address id posted from a tampered form resolves to
 * nothing and is a 404. The owner is never a form field — SaveAddressAction
 * takes the signed-in user — and `is_default` is not fillable, so the flag only
 * ever moves through SetDefaultAddressAction.
 *
 * The chosen address is handed to PlaceOrderAction as a model, which re-checks
 * ownership and serviceability itself. This screen is the convenience, not the
 * guard.
 *
 * Requires the host component to provide customerId() and $blocked.
 */
trait ChoosesTheDeliveryAddress
{
    use FocusesFirstInvalidField;

    /** The chosen saved address. Null until one is picked or preselected. */
    public ?int $addressId = null;

    public bool $addingAddress = false;

    public string $addressSearch = '';

    /**
     * The inline "add new address" form. There is no `state` field and no
     * split flat/street pair because `addresses` has neither column.
     *
     * @var array<string, mixed>
     */
    public array $form = self::BLANK_FORM;

    /** @var array<string, mixed> */
    private const BLANK_FORM = [
        'label' => 'Home',
        'contact_name' => '',
        'contact_phone' => '',
        'address_line' => '',
        'city' => '',
        'pincode' => '',
        'is_default' => false,
    ];

    /** On-screen order, so the first message a customer sees is the top one. */
    private const FIELD_ORDER = [
        'form.contact_name', 'form.contact_phone', 'form.address_line',
        'form.city', 'form.pincode', 'form.label',
    ];

    public function chooseAddress(int $id): void
    {
        $this->addressId = (int) $this->addressOrFail($id)->id;
        $this->blocked = null;
    }

    public function showAddressForm(): void
    {
        $this->addingAddress = true;
        $this->resetValidation();
    }

    public function hideAddressForm(): void
    {
        $this->addingAddress = false;
        $this->resetValidation();
        $this->resetAddressForm();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'form.label' => ['required', 'string', 'max:40'],
            'form.contact_name' => ['required', 'string', 'max:120'],
            'form.contact_phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'form.address_line' => ['required', 'string', 'max:255'],
            'form.city' => ['required', 'string', 'max:80'],
            // One definition of this regex in the app — App\Support\Pincode.
            // A second spelling is a screen that accepts what another refuses.
            'form.pincode' => ['required', Pincode::RULE],
            'form.is_default' => ['boolean'],
        ];
    }

    /**
     * One message per field per rule — never a generic "please fill all
     * fields". The pincode message names the consequence, because
     * ServiceabilityChecker falls back to the pincode on an un-pinned address.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'form.label.required' => 'Give this address a short name, for example Home or Office.',
            'form.label.max' => 'Keep the address name under 40 characters.',
            'form.contact_name.required' => 'Please enter the name of the person receiving this order.',
            'form.contact_name.max' => 'The recipient name cannot exceed 120 characters.',
            'form.contact_phone.required' => 'Please enter a mobile number the store can call on delivery.',
            'form.contact_phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.address_line.required' => 'Please enter the flat, building, street and area.',
            'form.address_line.max' => 'Keep the address under 255 characters.',
            'form.city.required' => 'Please enter the city this address is in.',
            'form.city.max' => 'The city name cannot exceed 80 characters.',
            'form.pincode.required' => 'Please enter the 6-digit PIN code — it decides whether this store delivers here.',
            'form.pincode.regex' => 'Enter a valid 6-digit Indian PIN code, for example 411001.',
        ];
    }

    public function saveAddress(): void
    {
        $this->validateAndFocus($this->rules(), $this->messages(), self::FIELD_ORDER);

        $address = app(SaveAddressAction::class)->handle(
            Auth::user(),
            AddressData::fromArray($this->form),
        );

        if ((bool) $this->form['is_default']) {
            app(SetDefaultAddressAction::class)->handle($address);
        }

        $this->addressId = (int) $address->id;
        $this->addingAddress = false;
        $this->addressSearch = '';
        $this->blocked = null;
        $this->resetAddressForm();

        $this->js("notify('Address saved.')");
    }

    /** @throws NotFoundHttpException */
    private function addressOrFail(int $id): Address
    {
        $address = app(AddressRepositoryContract::class)
            ->findForCustomer($id, $this->customerId());

        // 404 and not 403: another customer's address does not exist here.
        abort_if($address === null, 404);

        return $address;
    }

    /**
     * The address book filtered by the search box. An in-memory filter over a
     * collection the repository already scoped — a customer's book is a handful
     * of rows, so there is nothing here worth a second query.
     *
     * @param  Collection<int, Address>  $addresses
     * @return Collection<int, Address>
     */
    private function matchingAddresses(Collection $addresses): Collection
    {
        $needle = mb_strtolower(trim($this->addressSearch));

        if ($needle === '') {
            return $addresses;
        }

        return $addresses->filter(fn (Address $address): bool => str_contains(
            mb_strtolower($address->label.' '.$address->contact_name.' '.$address->summary()),
            $needle,
        ));
    }

    private function resetAddressForm(): void
    {
        $this->form = self::BLANK_FORM;
    }
}
