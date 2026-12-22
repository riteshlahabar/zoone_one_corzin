<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire\Concerns;

use App\Actions\Account\Data\AccountDetailsData;
use App\Actions\Account\UpdateAccountDetailsAction;
use App\Enums\UserRole;
use App\Livewire\Crud\Config\Field;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * The account owner's own name, login email and mobile, on My store → Profile
 * and, for a seller who cannot open that yet, on Account status.
 *
 * Always the signed-in login; no id anywhere. A screen a staff user can open
 * must ask PanelGate::isOwner() before it uses any of these: staff details are
 * the owner's to change. `role` and `is_active` are not fields, so there is
 * nothing to post at them.
 */
trait EditsOwnDetails
{
    /** @return list<Field> */
    private function ownDetailsFields(): array
    {
        return [
            Field::text('owner_name', 'Your name')->required()->width(4),
            Field::email('owner_email', 'Your login email')->required()->width(4)
                ->hint('You sign in with this address.'),
            Field::text('owner_phone', 'Your mobile number')->width(4)
                ->placeholder('9876543210')
                ->hint('You can sign in with it too, and ZooneOne reaches you on it.'),
        ];
    }

    /** @return array<string, string> */
    private function ownDetailsValues(): array
    {
        $user = $this->ownUser();

        return ['owner_name' => $user->name, 'owner_email' => $user->email, 'owner_phone' => $user->phone ?? ''];
    }

    /** @return array<string, list<mixed>> */
    private function ownDetailsRules(): array
    {
        $id = $this->ownUser()->getKey();

        return [
            'form.owner_name' => ['required', 'string', 'max:150'],
            'form.owner_email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            // It signs in on the seller login, so it is unique among those logins.
            'form.owner_phone' => ['nullable', 'string', 'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('users', 'phone')->whereIn('role', UserRole::sellerLogins())->ignore($id)],
        ];
    }

    /** @return array<string, string> */
    private function ownDetailsMessages(): array
    {
        return [
            'form.owner_name.required' => 'Please enter your name.',
            'form.owner_name.max' => 'Your name cannot exceed 150 characters.',
            'form.owner_email.required' => 'Please enter the email address you sign in with.',
            'form.owner_email.email' => 'That does not look like a valid email address.',
            'form.owner_email.unique' => 'Another account already uses that email address.',
            'form.owner_phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.owner_phone.unique' => 'Another seller or staff login already uses that mobile number.',
        ];
    }

    /** As they are stored, so the "already used" checks compare like with like. */
    private function tidyOwnDetails(): void
    {
        foreach (['owner_name', 'owner_email', 'owner_phone'] as $key) {
            if (is_string($this->form[$key] ?? null)) {
                $this->form[$key] = trim($this->form[$key]);
            }
        }

        if (is_string($this->form['owner_email'] ?? null)) {
            $this->form['owner_email'] = mb_strtolower($this->form['owner_email']);
        }
    }

    private function saveOwnDetails(): void
    {
        app(UpdateAccountDetailsAction::class)->handle($this->ownUser(), AccountDetailsData::fromArray([
            'name' => $this->form['owner_name'],
            'email' => $this->form['owner_email'],
            'phone' => $this->form['owner_phone'] ?? '',
        ]));
    }

    private function ownUser(): User
    {
        $user = Auth::user();

        abort_if(! $user instanceof User, 403);

        return $user;
    }
}
