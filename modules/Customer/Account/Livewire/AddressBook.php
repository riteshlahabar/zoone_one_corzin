<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Customer\DeleteAddressAction;
use App\Actions\Customer\SaveAddressAction;
use App\Actions\Customer\SetDefaultAddressAction;
use App\Models\Address;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\EditsAnAddress;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;

/**
 * Account → My Addresses: the book checkout preselects from.
 *
 * Every one of the four operations takes an address *id from the browser*, so
 * every one of them resolves it through AddressRepository::findForCustomer()
 * with `Auth::id()` — the only lookup that proves ownership. Another
 * customer's id finds nothing and the screen says so rather than acting; the
 * route carries no id, so there is no URL to 404.
 *
 * `is_default` is never written here. SetDefaultAddressAction owns it, which is
 * what keeps a book from ending up with two defaults.
 *
 * The design's STATE and "delivery instructions" boxes are absent: `addresses`
 * has no such columns and nothing in the marketplace reads them.
 */
#[Layout('customer::layouts.app')]
#[Title('My Addresses — ZOONE ONE')]
final class AddressBook extends Component
{
    use EditsAnAddress;
    use FocusesFirstInvalidField;

    public bool $showForm = false;

    /** The address being corrected, or null when the form is a new one. */
    public ?int $editingId = null;

    public function render(): View
    {
        $customer = $this->customer();

        return view('customer::account.addresses', [
            'customer' => $customer,
            'addresses' => app(AddressRepositoryContract::class)
                ->allForCustomer((int) $customer->id),
        ]);
    }

    public function addAddress(): void
    {
        $customer = $this->customer();

        $this->editingId = null;
        $this->resetValidation();
        $this->blankAddressForm((string) $customer->name, (string) ($customer->phone ?? ''));
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $address = $this->ownAddress($id);

        if ($address === null) {
            $this->dispatch('address-missing');

            return;
        }

        $this->editingId = (int) $address->id;
        $this->resetValidation();
        $this->fillAddressForm($address);
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validateAndFocus($this->rules(), $this->messages(), $this->fieldOrder());

        $existing = $this->editingId === null ? null : $this->ownAddress($this->editingId);

        if ($this->editingId !== null && $existing === null) {
            $this->dispatch('address-missing');
            $this->closeForm();

            return;
        }

        $saved = app(SaveAddressAction::class)->handle($this->customer(), $this->addressData(), $existing);

        // A tick on the box is a request to run the Action, not a column the
        // form wrote. Unticking it is not a request to clear the flag — a book
        // with rows must always have a default for checkout to preselect.
        if ($this->makeDefault && ! $saved->is_default) {
            app(SetDefaultAddressAction::class)->handle($saved);
        }

        $this->closeForm();
        $this->dispatch('address-saved');
    }

    public function remove(int $id): void
    {
        $address = $this->ownAddress($id);

        if ($address === null) {
            $this->dispatch('address-missing');

            return;
        }

        app(DeleteAddressAction::class)->handle($address);

        if ($this->editingId === (int) $address->id) {
            $this->closeForm();
        }

        $this->dispatch('address-removed');
    }

    public function makeDefaultAddress(int $id): void
    {
        $address = $this->ownAddress($id);

        if ($address === null) {
            $this->dispatch('address-missing');

            return;
        }

        app(SetDefaultAddressAction::class)->handle($address);

        $this->dispatch('address-default-set');
    }

    /**
     * The one lookup every operation above goes through. The customer id comes
     * from the session, never from the request, so an id belonging to someone
     * else simply does not resolve.
     */
    private function ownAddress(int $id): ?Address
    {
        return app(AddressRepositoryContract::class)
            ->findForCustomer($id, (int) $this->customer()->id);
    }

    private function customer(): User
    {
        $customer = Auth::user();

        abort_if($customer === null, 403);

        return $customer;
    }
}
