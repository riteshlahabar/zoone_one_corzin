<?php

declare(strict_types=1);

namespace Modules\Seller\Staff\Livewire;

use App\Actions\SellerStaff\CreateStaffAction;
use App\Actions\SellerStaff\Data\StaffData;
use App\Actions\SellerStaff\UpdateStaffAction;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Livewire\Concerns\ExplainsClearedPasswords;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Seller\Auth\Livewire\Register;

/**
 * Account → Staff → add / edit: the login, the shops it may open and what it
 * may do there. The role, the account and the Active switch are not on the
 * form, so nothing posted here can make an owner or an admin.
 *
 * The password goes one way: it is cleared before every response and never
 * filled in on edit, where an empty box keeps the present one.
 */
#[Layout('cuba.layouts.master')]
final class StaffForm extends ResourceForm
{
    use Concerns\ManagesOwnStaff;
    use ExplainsClearedPasswords;

    #[Locked]
    public ?int $staffId = null;

    /** The login being edited, so its own email and mobile are not "taken". */
    #[Locked]
    public ?int $userId = null;

    public function mount(?int $id = null): void
    {
        $this->form = [...$this->blankForm(), 'store_ids' => [], 'permissions' => []];

        if ($id === null) {
            return;
        }

        $staff = $this->ownStaff($id);
        $this->staffId = (int) $staff->id;
        $this->userId = (int) $staff->user_id;
        $this->form = [
            ...$this->form,
            'name' => $staff->user->name,
            'phone' => (string) $staff->user->phone,
            'email' => $staff->user->email,
            // Strings, as a ticked checkbox sends them.
            'store_ids' => array_map(strval(...), $staff->stores->modelKeys()),
            'permissions' => array_values((array) $staff->permissions),
        ];
    }

    public function submit(): mixed
    {
        try {
            return parent::submit();
        } catch (ValidationException $e) {
            $this->explainClearedPasswords($e, 'form.password', $this->form['password'] ?? '');

            throw $e;
        } finally {
            $this->form['password'] = '';
        }
    }

    protected function formConfig(): FormConfig
    {
        $new = $this->staffId === null;

        return FormConfig::make($new ? 'Add staff' : 'Edit staff')
            ->subtitle('This user signs in on the same seller login page, with the mobile number or email below.')
            ->section('Login', [
                Field::text('name', 'Name')->required()->width(6),
                Field::text('phone', 'Mobile number')->required()->width(6)->placeholder('9876543210'),
                Field::email('email', 'Email')->required()->width(6),
                Field::password('password', $new ? 'Password' : 'New password')->required($new)->width(6)
                    ->hint($new
                        ? 'At least 8 characters. Give it to the user yourself; it is not sent by email.'
                        : 'Leave empty to keep the present password. A new one signs the user out everywhere.'),
            ])
            ->section('Shops this user may open', [
                $this->checklist('store_ids', 'Shops', $this->account()->stores()->pluck('store_name', 'id')->all()),
            ])
            ->section('What this user may do', [
                $this->checklist('permissions', 'Permissions', StaffPermission::options()),
            ], 'Staff users, KYC, bank details, wallet, subscription and adding or publishing stores stay with you.')
            ->submitLabel($new ? 'Add staff' : 'Save changes')
            ->cancelRoute('seller.staff.index');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:150'],
            'form.phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('users', 'phone')->whereIn('role', UserRole::sellerLogins())->ignore($this->userId)],
            'form.email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->userId)],
            'form.password' => $this->staffId === null ? Register::PASSWORD_RULES : ['nullable', 'string', 'min:8'],
            'form.store_ids' => ['required', 'array'],
            'form.store_ids.*' => ['integer', Rule::in($this->account()->stores()->pluck('id')->all())],
            'form.permissions' => ['required', 'array'],
            'form.permissions.*' => ['string', Rule::in(StaffPermission::values())],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Enter the name of this user.',
            'form.name.max' => 'The name cannot exceed 150 characters.',
            'form.phone.required' => 'Enter the mobile number of this user.',
            'form.phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.phone.unique' => 'A seller login already uses this mobile number.',
            'form.email.required' => 'Enter the email address of this user.',
            'form.email.email' => 'That does not look like a valid email address.',
            'form.email.unique' => 'An account already uses that email address. Use another one.',
            'form.email.max' => 'An email address cannot exceed 150 characters.',
            'form.password.required' => 'Set a password for this user.',
            'form.password.min' => 'A password needs at least 8 characters.',
            'form.store_ids.required' => 'Choose at least one shop.',
            'form.store_ids.*.in' => 'Choose from your own shops.',
            'form.store_ids.*.integer' => 'Choose from your own shops.',
            'form.permissions.required' => 'Choose at least one thing this user may do.',
            'form.permissions.*.in' => 'Choose from the list.',
        ];
    }

    protected function persist(): ?string
    {
        $data = StaffData::fromArray($this->form);

        if ($this->staffId === null) {
            app(CreateStaffAction::class)->handle($this->account(), $data, $this->owner());
            session()->flash('success', "\"{$data->name}\" was added and can sign in now.");
        } else {
            app(UpdateStaffAction::class)->handle($this->ownStaff($this->staffId), $this->account(), $data, $this->owner());
            session()->flash('success', "\"{$data->name}\" was saved.");
        }

        return route('seller.staff.index');
    }

    public function render(): View
    {
        $title = $this->staffId === null ? 'Add staff' : 'Edit staff';

        return parent::render()->layoutData([
            'pageTitle' => $title,
            'breadcrumbs' => [['label' => 'Staff', 'route' => 'seller.staff.index'], ['label' => $title]],
        ]);
    }

    /** @param  array<int|string, string>  $options */
    private function checklist(string $key, string $label, array $options): Field
    {
        $field = Field::view($key, $label, 'seller-staff::checklist')->required()->errorPrefixes("form.{$key}.");
        $field->options = $options;

        return $field;
    }
}
