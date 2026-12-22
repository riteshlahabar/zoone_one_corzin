<?php

declare(strict_types=1);

namespace Modules\Seller\Wallet\Livewire;

use App\Actions\Wallet\RequestWithdrawalAction;
use App\Exceptions\WalletException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Support\Money;
use App\Support\Wallet\SellerWallet;
use App\Support\Wallet\WalletSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;

/**
 * Wallet → Request withdrawal. The screen checks the amount against the
 * minimum and the available balance for a field message; the Action checks
 * again, under a lock, and its refusal lands on the same field.
 */
#[Layout('cuba.layouts.master')]
final class WithdrawalForm extends ResourceForm
{
    use StaysOnItsStore;

    public function mount(): void
    {
        $this->form = $this->blankForm();
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Request withdrawal',
            'breadcrumbs' => [['label' => 'Wallet'], ['label' => 'Request withdrawal']],
        ]);
    }

    protected function formConfig(): FormConfig
    {
        $summary = $this->summary();

        return FormConfig::make('Request withdrawal')
            ->subtitle("Available: {$summary->available()->format()} · minimum {$summary->minimumWithdrawal->format()}"
                .($summary->hasDues() ? " · you owe ZooneOne {$summary->dues()->format()} in COD commission" : ''))
            ->section('Amount', [
                Field::money('amount_rupees', 'Amount to withdraw')->required()->width(4)
                    ->hint('Paid to your verified bank account.'),
            ])
            ->submitLabel('Request withdrawal')
            ->cancelRoute('seller.wallet.withdrawals');
    }

    protected function rules(): array
    {
        $summary = $this->summary();

        return [
            'form.amount_rupees' => [
                'required', 'numeric', 'regex:/^\d+(\.\d{1,2})?$/',
                'min:'.$summary->minimumWithdrawal->toRupees(),
                'max:'.$summary->available()->toRupees(),
            ],
        ];
    }

    protected function validationMessages(): array
    {
        $summary = $this->summary();

        return [
            'form.amount_rupees.required' => 'Enter how much you want to withdraw.',
            'form.amount_rupees.numeric' => 'The amount must be a number, such as 750 or 750.50.',
            'form.amount_rupees.regex' => 'Use rupees with at most two decimals, such as 750.50.',
            'form.amount_rupees.min' => "The smallest withdrawal is {$summary->minimumWithdrawal->format()}.",
            'form.amount_rupees.max' => "You can withdraw at most {$summary->available()->format()} right now.",
        ];
    }

    protected function persist(): ?string
    {
        try {
            $request = app(RequestWithdrawalAction::class)->handle(
                app(CurrentStore::class)->orFail(),
                Money::fromRupees((string) $this->form['amount_rupees']),
                auth()->user(),
            );
        } catch (WalletException $e) {
            $this->addError('form.amount_rupees', $e->getMessage());
            $this->focusFirstInvalid();

            throw ValidationException::withMessages(['form.amount_rupees' => $e->getMessage()]);
        }

        session()->flash('success', "Withdrawal of {$request->amount()->format()} requested. ZooneOne will confirm it here.");

        return route('seller.wallet.withdrawals');
    }

    private function summary(): WalletSummary
    {
        return app(SellerWallet::class)->summary((int) app(CurrentStore::class)->orFail()->id);
    }
}
