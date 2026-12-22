<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Account\ChangeAccountPasswordAction;
use App\Livewire\Concerns\ExplainsClearedPasswords;
use App\Livewire\Concerns\ThrottlesPasswordChecks;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;

/**
 * Account → Change password: the signed-in login's own password, and nothing
 * else. The owner's name, email and mobile are on My store → Profile.
 *
 * Open to staff, and at every seller status. It is only reached once
 * `current_password` has proved the person typing is the account holder rather
 * than someone at an unlocked desk.
 */
#[Layout('cuba.layouts.master')]
final class ChangePasswordForm extends ResourceForm
{
    use ExplainsClearedPasswords, ThrottlesPasswordChecks;

    public function mount(): void
    {
        $this->form = $this->blankForm();
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Change password',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Change password']],
        ]);
    }

    /**
     * Livewire sends every public property back to the browser with the
     * response, so a plaintext password left in `$form` after a rejected
     * submit would ride along with the error messages. Cleared on the way out
     * of both paths, which means the three boxes are always empty in any
     * response.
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
            $this->form = $this->blankForm();
        }
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Change password')
            ->fields([
                Field::password('current_password', 'Current password')->required()->width(4),
                Field::password('password', 'New password')->required()->width(4)->hint('At least 8 characters.'),
                Field::password('password_confirmation', 'Repeat new password')->required()->width(4),
            ])
            ->submitLabel('Change password')
            // A seller who may not trade yet is sent on to its status page from there.
            ->cancelRoute('seller.dashboard');
    }

    protected function rules(): array
    {
        return [
            // Checked against the signed-in account by the framework.
            'form.current_password' => ['bail', 'required', 'string', 'current_password'],
            'form.password' => ['bail', 'required', 'string', 'min:8', 'same:form.password_confirmation'],
            'form.password_confirmation' => ['required', 'string'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.current_password.required' => 'Enter your current password.',
            'form.current_password.current_password' => 'That is not your current password.',
            'form.password.required' => 'Enter a new password.',
            'form.password.min' => 'A new password needs at least 8 characters.',
            'form.password.same' => 'The two new passwords do not match.',
            'form.password_confirmation.required' => 'Repeat the new password to confirm it.',
        ];
    }

    protected function persist(): ?string
    {
        app(ChangeAccountPasswordAction::class)->handle($this->user(), (string) $this->form['password']);

        session()->flash('success', 'Your password was changed.');

        return route('seller.account');
    }

    /** The signed-in account. No id on this route, so there is nothing to swap. */
    private function user(): User
    {
        $user = Auth::user();

        abort_if($user === null, 403);

        return $user;
    }
}
