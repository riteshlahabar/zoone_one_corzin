<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Account\ChangeAccountPasswordAction;
use App\Actions\Account\Data\AccountDetailsData;
use App\Actions\Account\UpdateAccountDetailsAction;
use App\Livewire\Concerns\ExplainsClearedPasswords;
use App\Livewire\Concerns\ThrottlesPasswordChecks;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Modules\Seller\Access\PanelGate;

/**
 * Account → Profile: the signed-in account's own login details.
 *
 * This is the **account**, not the store. Store name, address and licences are
 * on seller.store.profile; what lives here is the name on the login, the email
 * it signs in with, a contact number and the password. The two are deliberately
 * separate screens because they are separate records with separate rules.
 *
 * Reachable at every seller status — a rejected store still owns its login and
 * may still need to fix the email a decision was sent to.
 *
 * The password is optional on this form: leave the three boxes empty and only
 * the details are saved. It is a separate decision, so it goes to a separate
 * Action, and it is only reached once `current_password` has proved the person
 * typing is the account holder rather than someone at an unlocked desk.
 *
 * `role` and `is_active` are not fields here. There is nothing to post, so
 * there is no privilege to escalate.
 */
#[Layout('cuba.layouts.master')]
final class AccountProfileForm extends ResourceForm
{
    use ExplainsClearedPasswords, ThrottlesPasswordChecks;

    public function mount(): void
    {
        $user = $this->user();

        $this->form = $this->blankForm();
        $this->fillForm([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
        ]);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Profile',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Profile']],
        ]);
    }

    /**
     * Livewire sends every public property back to the browser with the
     * response, so a plaintext password left in `$form` after a rejected
     * submit would ride along with the error messages. Cleared on the way out
     * of both paths, which means the three boxes are always empty in any
     * response — the seller retypes them, which is what a password change
     * asks for anyway.
     */
    public function submit(): mixed
    {
        try {
            // Wrong current passwords are capped (ThrottlesPasswordChecks).
            return $this->checkingCurrentPassword('form.current_password', fn () => parent::submit());
        } catch (ValidationException $e) {
            $this->explainClearedPasswords($e, 'form.password', $this->form['password'] ?? '');

            throw $e;
        } finally {
            $this->clearPasswordFields();
        }
    }

    protected function formConfig(): FormConfig
    {
        // A staff user's name, email and mobile are the owner's to change
        // (UpdateAccountDetailsAction keeps them), so they are shown locked.
        $staff = app(PanelGate::class)->isStaff();

        return FormConfig::make('Your profile')
            ->subtitle($staff
                ? 'Your name, email and mobile number are set by the shop owner. Ask the owner to change them. You can change your password here.'
                : 'These are your login details. Your store name, address and licences are under My store → Profile.')
            ->section('Your details', [
                Field::text('name', 'Your name')->required(! $staff)->disabled($staff)->width(4),
                Field::email('email', 'Login email')->required(! $staff)->disabled($staff)->width(4)
                    ->hint('You sign in with this address.'),
                Field::text('phone', $staff ? 'Mobile number' : 'Contact number')->disabled($staff)->width(4)
                    ->placeholder('9876543210')
                    ->hint($staff ? 'You can sign in with this number too.' : 'Optional. How ZooneOne reaches you about your account.'),
            ])
            ->section('Change password', [
                Field::password('current_password', 'Current password')->width(4)
                    ->hint('Only needed if you are setting a new password.'),
                Field::password('password', 'New password')->width(4)
                    ->hint('At least 8 characters.'),
                Field::password('password_confirmation', 'Repeat new password')->width(4),
            ])
            ->submitLabel('Save profile')
            // Staff open this page too, and KYC is the owner's.
            ->cancelRoute(app(PanelGate::class)->isOwner() ? 'seller.kyc' : 'seller.dashboard');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:150'],
            'form.email' => [
                'required', 'email', 'max:150',
                // Scoped to this account, so saving the form unchanged is not
                // "that email is taken" against itself.
                Rule::unique('users', 'email')->ignore($this->user()->getKey()),
            ],
            'form.phone' => ['nullable', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            // `current_password` is checked against the signed-in account by
            // the framework, and only asked for when a new one is being set.
            'form.current_password' => ['nullable', 'required_with:form.password', 'current_password'],
            'form.password' => ['nullable', 'string', 'min:8', 'same:form.password_confirmation'],
            'form.password_confirmation' => ['nullable', 'required_with:form.password'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Please enter your name.',
            'form.name.max' => 'Your name cannot exceed 150 characters.',
            'form.email.required' => 'Please enter the email address you sign in with.',
            'form.email.email' => 'That does not look like a valid email address.',
            'form.email.unique' => 'Another account already uses that email address.',
            'form.phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.current_password.required_with' => 'Enter your current password to set a new one.',
            'form.current_password.current_password' => 'That is not your current password.',
            'form.password.min' => 'A new password needs at least 8 characters.',
            'form.password.same' => 'The two new passwords do not match.',
            'form.password_confirmation.required_with' => 'Repeat the new password to confirm it.',
        ];
    }

    /**
     * Details first, password second, each through its own Action. A blank
     * password section is not a password change, so nothing is written for it.
     */
    protected function persist(): ?string
    {
        $user = $this->user();

        app(UpdateAccountDetailsAction::class)->handle($user, AccountDetailsData::fromArray($this->form));

        $newPassword = (string) ($this->form['password'] ?? '');

        if ($newPassword !== '') {
            app(ChangeAccountPasswordAction::class)->handle($user, $newPassword);

            session()->flash('success', 'Profile saved and your password was changed.');
        } else {
            session()->flash('success', 'Profile saved.');
        }

        return route('seller.account');
    }

    private function clearPasswordFields(): void
    {
        $this->form['current_password'] = '';
        $this->form['password'] = '';
        $this->form['password_confirmation'] = '';
    }

    /** The signed-in account. No id on this route, so there is nothing to swap. */
    private function user(): User
    {
        $user = Auth::user();

        abort_if($user === null, 403);

        return $user;
    }
}
