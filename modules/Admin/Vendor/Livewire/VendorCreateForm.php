<?php

declare(strict_types=1);

namespace Modules\Admin\Vendor\Livewire;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\SellerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/**
 * Vendor Management → Add Vendor (point 62, answer 12): the admin opens a
 * seller account — name, mobile, email and a password, hashed by the User
 * model. It starts pending, like a self-registered one: the vendor uploads
 * KYC and adds stores after approval. No invitation or OTP yet, and no KYC,
 * GST or bank fields here.
 */
#[Layout('cuba.layouts.master')]
class VendorCreateForm extends ResourceForm
{
    public function mount(): void
    {
        $this->form = ['name' => '', 'phone' => '', 'email' => '', 'password' => ''];
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Add vendor')
            ->subtitle('Opens a seller account. The vendor signs in with this email or mobile, completes KYC and adds stores.')
            ->section('Vendor', [
                Field::text('name', 'Vendor or owner name')->required()->width(6),
                Field::text('phone', 'Mobile number')->required()->width(6)->placeholder('9876543210'),
                Field::email('email', 'Email address')->required()->width(6),
                Field::password('password', 'Password')->required()->width(6)->hint('At least 8 characters. Stored hashed; share it with the vendor safely.'),
            ])
            ->submitLabel('Create vendor')
            ->cancelRoute('admin.vendor.index');
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:150'],
            'form.phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/', Rule::unique('users', 'phone')->where('role', UserRole::Seller->value)],
            'form.email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'form.password' => ['required', 'string', 'min:8'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.name.required' => 'Enter the vendor or owner name.',
            'form.phone.required' => 'Enter the vendor\'s mobile number.',
            'form.phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'form.phone.unique' => 'A vendor already uses this mobile number.',
            'form.email.required' => 'Enter the vendor\'s email address.',
            'form.email.email' => 'That does not look like a valid email address.',
            'form.email.unique' => 'An account already uses that email address.',
            'form.password.required' => 'Set a password.',
            'form.password.min' => 'A password needs at least 8 characters.',
        ];
    }

    protected function persist(): ?string
    {
        $account = DB::transaction(function (): SellerAccount {
            $owner = User::query()->create([
                'name' => trim((string) $this->form['name']),
                'email' => mb_strtolower(trim((string) $this->form['email'])),
                'phone' => trim((string) $this->form['phone']),
                'password' => (string) $this->form['password'],
                'role' => UserRole::Seller->value,
                'is_active' => true,
            ]);
            $account = SellerAccount::query()->create(['user_id' => $owner->id]);
            app(RecordSellerEventAction::class)->forAccount((int) $account->id, SellerEvent::Registered, auth()->user());

            return $account;
        });

        $this->form['password'] = '';
        session()->flash('success', 'Vendor account created. It is pending until its KYC is approved.');

        return route('admin.vendor.review', ['id' => $account->id]);
    }
}
