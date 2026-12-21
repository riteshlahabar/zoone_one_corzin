<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Wallet\SaveBankAccountAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\SellerAccount;
use App\Models\SellerBankAccount;
use App\Support\BankAccountNumber;
use App\Support\IfscCode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Seller\Account\Livewire\Concerns\LooksUpIfsc;
use Modules\Seller\Shell\CurrentStore;

/**
 * Bank details, nested below the KYC documents table: the one place a store
 * enters the account its payouts are transferred to. /seller/wallet/bank
 * redirects here, so there is a single source of truth.
 *
 * The seller account's own row only: no id anywhere, the account comes from CurrentStore.
 * The saved account number is never sent to the browser: the box starts empty,
 * the saved one is shown masked, and leaving it blank keeps it. A number just
 * typed stays in the box until the save succeeds, so a mistake in another field
 * never costs the seller the number. Any change to a verified account clears
 * the verification (SaveBankAccountAction).
 */
final class BankDetailsForm extends ResourceForm
{
    use LooksUpIfsc;

    /** Said beside the button after a save. Protected, so it lasts for that one response. */
    protected ?string $saved = null;

    public function mount(): void
    {
        $this->fillFrom($this->account());
    }

    public function render(): View
    {
        return view('seller-account::partials.bank-details', [
            'config' => $this->formConfig(),
            'account' => $this->account(),
            'saved' => $this->saved,
            'ifscNote' => $this->ifscNote(),
        ]);
    }

    /** Puts the IFSC in capitals without spaces as the seller leaves the box, so what is shown is what is saved. */
    public function updatedFormIfsc(mixed $value): void
    {
        $this->form['ifsc'] = IfscCode::clean($value);
    }

    protected function formConfig(): FormConfig
    {
        $account = $this->account();
        $numberHint = $account === null
            ? '9 to 18 digits.'
            : 'Saved: '.$account->masked_account_number.'. Leave blank to keep it.';

        return FormConfig::make('Bank details')
            ->section(null, [
                Field::text('account_holder', 'Account holder name')->required()->width(12),
                Field::text('account_number', 'Account number')->required($account === null)->width(6)
                    ->hint($numberHint),
                Field::text('account_number_confirmation', 'Confirm account number')->required($account === null)->width(6),
                Field::text('ifsc', 'IFSC')->required()->width(6)->placeholder('SBIN0001234')
                    ->hint('11 characters: 4 letters, a zero, then 6 letters or digits.'),
                Field::text('bank_name', 'Bank name')->required()->width(6),
                Field::text('branch', 'Branch')->width(6)->hint('Optional.'),
                Field::text('upi_id', 'UPI ID')->width(6)->placeholder('name@bank')->hint('Optional.'),
            ])
            ->submitLabel('Save bank details');
    }

    protected function rules(): array
    {
        $numberRequired = $this->account() === null ? 'required' : 'nullable';

        return [
            'form.account_holder' => ['required', 'string', 'max:120'],
            'form.bank_name' => ['required', 'string', 'max:120'],
            'form.account_number' => [$numberRequired, 'regex:'.SellerBankAccount::ACCOUNT_PATTERN],
            'form.account_number_confirmation' => [$numberRequired, 'required_with:form.account_number', 'same:form.account_number'],
            'form.ifsc' => ['required', 'regex:'.SellerBankAccount::IFSC_PATTERN, $this->ifscIsKnown()],
            'form.branch' => ['nullable', 'string', 'max:120'],
            'form.upi_id' => ['nullable', 'max:80', 'regex:'.SellerBankAccount::UPI_PATTERN],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.account_holder.required' => 'Enter the name on the bank account.',
            'form.account_holder.max' => 'The account holder name cannot exceed 120 characters.',
            'form.bank_name.required' => 'Enter the name of your bank.',
            'form.bank_name.max' => 'The bank name cannot exceed 120 characters.',
            'form.account_number.required' => 'Enter your bank account number.',
            'form.account_number.regex' => 'An account number has 9 to 18 digits and no letters.',
            'form.account_number_confirmation.required' => 'Repeat the account number to confirm it.',
            'form.account_number_confirmation.required_with' => 'Repeat the account number to confirm it.',
            'form.account_number_confirmation.same' => 'The two account numbers do not match.',
            'form.ifsc.required' => 'Enter your branch IFSC.',
            'form.ifsc.regex' => 'An IFSC is 11 capitals and digits, like SBIN0001234 (the fifth is always 0).',
            'form.branch.max' => 'The branch name cannot exceed 120 characters.',
            'form.upi_id.regex' => 'A UPI ID looks like name@bank.',
            'form.upi_id.max' => 'The UPI ID cannot exceed 80 characters.',
        ];
    }

    protected function persist(): ?string
    {
        $account = $this->account();
        $number = (string) $this->form['account_number'];

        $saved = app(SaveBankAccountAction::class)->handle($this->sellerAccount(), [
            'account_holder' => (string) $this->form['account_holder'],
            // Blank keeps the saved number; the rules made it required on first save.
            'account_number' => $number !== '' ? $number : (string) $account?->account_number,
            'ifsc' => (string) $this->form['ifsc'],
            'bank_name' => (string) $this->form['bank_name'],
            'branch' => (string) $this->form['branch'],
            'upi_id' => (string) $this->form['upi_id'],
        ]);

        $this->saved = $saved->isVerified()
            ? 'Bank details saved.'
            : 'Bank details saved. ZooneOne will verify them before your next payout.';

        // Empties both number boxes: from here on only the masked number is shown.
        $this->fillFrom($saved);

        // Stay here: a redirect to this page's own #bank-details reloads nothing.
        return null;
    }

    public function submit(): mixed
    {
        $this->form = $this->cleaned();
        $this->checkIfscBeforeSave();

        return parent::submit();
    }

    /**
     * Called when the seller leaves a box while messages are showing: drops the
     * message of every field that is now right. Adds none; that is for a save.
     */
    public function recheck(): void
    {
        $shown = $this->getErrorBag()->messages();

        $stillWrong = Validator::make(
            ['form' => $this->cleaned()],
            $this->rules(),
            $this->validationMessages(),
            $this->validationAttributes(),
        )->errors()->messages();

        $this->setErrorBag(Arr::only($stillWrong, array_keys($shown)));
    }

    /**
     * The form as it is checked and saved: the IFSC in capitals without
     * spaces, the numbers without spaces and hyphens.
     *
     * @return array<string, mixed>
     */
    private function cleaned(): array
    {
        return [
            ...$this->form,
            'ifsc' => IfscCode::clean($this->form['ifsc'] ?? ''),
            'account_number' => BankAccountNumber::clean($this->form['account_number'] ?? ''),
            'account_number_confirmation' => BankAccountNumber::clean($this->form['account_number_confirmation'] ?? ''),
        ];
    }

    /** What is saved, except the account number, whose boxes are left empty. */
    private function fillFrom(?SellerBankAccount $account): void
    {
        $this->form = $this->blankForm();
        $this->startIfscFrom((string) $account?->ifsc);

        if ($account !== null) {
            $this->fillForm([
                'account_holder' => $account->account_holder,
                'ifsc' => $account->ifsc,
                'bank_name' => $account->bank_name,
                'branch' => $account->branch ?? '',
                'upi_id' => $account->upi_id ?? '',
            ]);
        }
    }

    /** The account's one bank account, shared by all its stores. */
    private function account(): ?SellerBankAccount
    {
        return SellerBankAccount::query()->where('seller_account_id', $this->sellerAccount()->id)->first();
    }

    private function sellerAccount(): SellerAccount
    {
        $account = app(CurrentStore::class)->account();
        abort_if($account === null, 404);

        return $account;
    }
}
