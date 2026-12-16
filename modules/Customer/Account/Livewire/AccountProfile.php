<?php

declare(strict_types=1);

namespace Modules\Customer\Account\Livewire;

use App\Actions\Account\ChangeAccountPasswordAction;
use App\Actions\Account\Data\AccountDetailsData;
use App\Actions\Account\UpdateAccountDetailsAction;
use App\Livewire\Concerns\ExplainsClearedPasswords;
use App\Livewire\Concerns\ThrottlesPasswordChecks;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Modules\Customer\Account\Livewire\Concerns\FocusesFirstInvalidField;
use Throwable;

/**
 * Account → My Profile: the signed-in customer's own login details.
 *
 * There is no id on this route and none in the component. The record is always
 * `Auth::user()`, so there is nothing a browser could swap. `role` and
 * `is_active` are not fields here either — AccountDetailsData drops them, so a
 * shopper cannot promote themselves by posting one.
 *
 * The password is optional: leave the three boxes empty and only the details
 * are saved. It is a separate decision, so it goes to a separate Action, and
 * only once `current_password` has proved who is typing.
 *
 * The design's date of birth, gender, city and pincode boxes are not here.
 * `users` has no such columns and no requirement asks for them; a customer's
 * city and pincode live on their addresses, which this screen links to.
 */
#[Layout('customer::layouts.app')]
#[Title('My Profile — ZOONE ONE')]
final class AccountProfile extends Component
{
    use ExplainsClearedPasswords;
    use FocusesFirstInvalidField;
    use ThrottlesPasswordChecks;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $editing = false;

    public function mount(): void
    {
        $this->fillFromAccount();
    }

    public function render(): View
    {
        $customer = $this->customer();
        $addresses = app(AddressRepositoryContract::class);

        return view('customer::account.profile', [
            'customer' => $customer,
            'defaultAddress' => $addresses->defaultForCustomer((int) $customer->id),
            'addressCount' => $addresses->countForCustomer((int) $customer->id),
        ]);
    }

    public function edit(): void
    {
        $this->editing = true;
    }

    public function cancel(): void
    {
        $this->editing = false;
        $this->resetValidation();
        $this->clearPasswordFields();
        $this->fillFromAccount();
    }

    /**
     * Details first, password second, each through its own Action. A blank
     * password section is not a password change, so nothing is written for it.
     *
     * The plaintext boxes are cleared on both paths: Livewire sends every
     * public property back with the response, so a password left in a property
     * after a rejected submit would ride along with the error messages.
     */
    public function save(): void
    {
        try {
            $this->checkingCurrentPassword('currentPassword', fn () => $this->validateAndFocus($this->rules(), $this->messages(), $this->fieldOrder()));
        } catch (Throwable $e) {
            $this->explainClearedPasswords($e, 'password', $this->password);
            $this->clearPasswordFields();

            throw $e;
        }

        $customer = $this->customer();

        app(UpdateAccountDetailsAction::class)->handle(
            $customer,
            AccountDetailsData::fromArray([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
            ]),
        );

        $changedPassword = $this->password !== '';

        if ($changedPassword) {
            app(ChangeAccountPasswordAction::class)->handle($customer, $this->password);
        }

        $this->clearPasswordFields();
        $this->editing = false;
        $this->fillFromAccount();

        $this->dispatch('profile-saved', changedPassword: $changedPassword);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'email', 'max:150',
                // Scoped to this account, so saving the form unchanged is not
                // "that email is taken" against itself.
                Rule::unique('users', 'email')->ignore($this->customer()->getKey()),
            ],
            'phone' => ['nullable', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'currentPassword' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'same:passwordConfirmation'],
            'passwordConfirmation' => ['nullable', 'required_with:password'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.max' => 'Your name cannot exceed 150 characters.',
            'email.required' => 'Please enter the email address you sign in with.',
            'email.email' => 'That does not look like a valid email address.',
            'email.unique' => 'Another account already uses that email address.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'currentPassword.required_with' => 'Enter your current password to set a new one.',
            'currentPassword.current_password' => 'That is not your current password.',
            'password.min' => 'A new password needs at least 8 characters.',
            'password.same' => 'The two new passwords do not match.',
            'passwordConfirmation.required_with' => 'Repeat the new password to confirm it.',
        ];
    }

    /** @return list<string> on-screen order, for the first-invalid highlight */
    private function fieldOrder(): array
    {
        return ['name', 'email', 'phone', 'currentPassword', 'password', 'passwordConfirmation'];
    }

    private function fillFromAccount(): void
    {
        $customer = $this->customer();

        $this->name = (string) $customer->name;
        $this->email = (string) $customer->email;
        $this->phone = (string) ($customer->phone ?? '');
    }

    private function clearPasswordFields(): void
    {
        $this->currentPassword = '';
        $this->password = '';
        $this->passwordConfirmation = '';
    }

    /**
     * The signed-in account, re-resolved on every mount, save and render
     * rather than held as a property — a model stored on a Livewire component
     * is round-tripped through the browser.
     */
    private function customer(): User
    {
        $customer = Auth::user();

        abort_if($customer === null, 403);

        return $customer;
    }
}
