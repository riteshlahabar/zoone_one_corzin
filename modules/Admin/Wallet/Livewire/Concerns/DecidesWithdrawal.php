<?php

declare(strict_types=1);

namespace Modules\Admin\Wallet\Livewire\Concerns;

use App\Actions\Wallet\ApproveWithdrawalAction;
use App\Actions\Wallet\RejectWithdrawalAction;
use App\Exceptions\WalletException;
use App\Models\WithdrawalRequest;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use Illuminate\Validation\ValidationException;

/**
 * Approve (with the bank reference) or reject (with a reason) one request.
 * The field checks put the message inline; the Actions are the floor — admin
 * role, still pending, row locked — and approval posts the ledger debit.
 */
trait DecidesWithdrawal
{
    public int $decidingId = 0;

    public string $reference = '';

    public string $rejectionReason = '';

    public function openDecision(int $id): void
    {
        $this->decidingId = $id;
        $this->reference = '';
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function closeDecision(): void
    {
        $this->openDecision(0);
    }

    public function approve(): void
    {
        $request = $this->decidingOrFail();

        $this->validateField('reference', ['required', 'string', 'min:4', 'max:64'], [
            'reference.required' => 'Enter the bank reference (UTR) for this transfer.',
            'reference.min' => 'A reference of fewer than four characters will not identify the transfer.',
            'reference.max' => 'Keep the reference under 64 characters.',
        ]);

        $this->decide(fn () => app(ApproveWithdrawalAction::class)->handle($request, auth()->user(), $this->reference),
            "{$request->amount()->format()} to {$request->seller->store_name} approved and debited from its wallet.");
    }

    public function reject(): void
    {
        $request = $this->decidingOrFail();

        $this->validateField('rejectionReason', ['required', 'string', 'min:4', 'max:255'], [
            'rejectionReason.required' => 'Enter why this request is rejected. The store will read it.',
            'rejectionReason.min' => 'Give the store a reason of at least four characters.',
            'rejectionReason.max' => 'Keep the reason under 255 characters.',
        ]);

        $this->decide(fn () => app(RejectWithdrawalAction::class)->handle($request, auth()->user(), $this->rejectionReason),
            "Withdrawal #{$request->id} rejected.");
    }

    private function decide(callable $action, string $success): void
    {
        try {
            $action();
            session()->flash('success', $success);
        } catch (WalletException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->closeDecision();
    }

    private function decidingOrFail(): WithdrawalRequest
    {
        $request = app(WithdrawalRepositoryContract::class)->find($this->decidingId);

        abort_if($request === null, 404);

        return $request;
    }

    /**
     * @param  array<int, string>  $rules
     * @param  array<string, string>  $messages
     */
    private function validateField(string $field, array $rules, array $messages): void
    {
        try {
            $this->validate([$field => $rules], $messages);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: $field);

            throw $e;
        }
    }
}
