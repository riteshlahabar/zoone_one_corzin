<?php

declare(strict_types=1);

namespace Modules\Admin\Wallet\Livewire;

use App\Actions\Wallet\PostLedgerAdjustmentAction;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Exceptions\WalletException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;

/**
 * Seller wallets → Post adjustment. The usual case: a store hands over the
 * COD commission it owes, and the admin credits it here to clear the dues.
 */
#[Layout('cuba.layouts.master')]
final class AdjustmentForm extends ResourceForm
{
    public function mount(): void
    {
        $this->form = $this->blankForm();
        $this->form['type'] = LedgerEntryType::Adjustment->value;
        $this->form['direction'] = LedgerDirection::Credit->value;
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Post adjustment',
            'breadcrumbs' => [
                ['label' => 'Seller wallets'],
                ['label' => 'Ledger', 'route' => 'admin.wallet.ledger'],
                ['label' => 'Post adjustment'],
            ],
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Post a wallet adjustment')
            ->subtitle('Credit raises what ZooneOne owes the store (e.g. COD dues received); debit lowers it.')
            ->section('Adjustment', [
                Field::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions())->required()->width(6),
                Field::select('type', 'Type', LedgerEntryType::manualOptions())->required()->width(3),
                Field::select('direction', 'Credit / debit', LedgerDirection::options())->required()->width(3),
                Field::money('amount_rupees', 'Amount')->required()->width(4),
                Field::text('note', 'Note shown to the store')->required()->width(8),
            ])
            ->submitLabel('Post adjustment')
            ->cancelRoute('admin.wallet.ledger');
    }

    protected function rules(): array
    {
        return [
            'form.seller_id' => ['required', 'integer', Rule::exists('sellers', 'id')],
            'form.type' => ['required', Rule::in(array_keys(LedgerEntryType::manualOptions()))],
            'form.direction' => ['required', Rule::in(LedgerDirection::values())],
            'form.amount_rupees' => ['required', 'numeric', 'regex:/^\d+(\.\d{1,2})?$/', 'min:0.01', 'max:10000000'],
            'form.note' => ['required', 'string', 'min:4', 'max:255'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.seller_id.required' => 'Choose the store this adjustment is for.',
            'form.seller_id.exists' => 'That store no longer exists.',
            'form.type.required' => 'Choose the type of adjustment.',
            'form.type.in' => 'Only an adjustment or a refund can be posted by hand.',
            'form.direction.required' => 'Choose credit or debit.',
            'form.direction.in' => 'Choose credit or debit.',
            'form.amount_rupees.required' => 'Enter the amount.',
            'form.amount_rupees.numeric' => 'The amount must be a number, such as 500 or 500.50.',
            'form.amount_rupees.regex' => 'Use rupees with at most two decimals.',
            'form.amount_rupees.min' => 'The amount must be more than zero.',
            'form.amount_rupees.max' => 'The amount cannot exceed ₹1,00,00,000.',
            'form.note.required' => 'Write a note. The store reads it on its ledger.',
            'form.note.min' => 'The note needs at least four characters.',
            'form.note.max' => 'Keep the note under 255 characters.',
        ];
    }

    protected function persist(): ?string
    {
        $seller = app(SellerRepositoryContract::class)->find((int) $this->form['seller_id']);
        abort_if(! $seller instanceof Seller, 404);

        try {
            app(PostLedgerAdjustmentAction::class)->handle(
                seller: $seller,
                type: LedgerEntryType::from((string) $this->form['type']),
                direction: LedgerDirection::from((string) $this->form['direction']),
                amount: Money::fromRupees((string) $this->form['amount_rupees']),
                note: (string) $this->form['note'],
                by: auth()->user(),
            );
        } catch (WalletException $e) {
            $this->addError('form.amount_rupees', $e->getMessage());
            $this->focusFirstInvalid();

            throw ValidationException::withMessages(['form.amount_rupees' => $e->getMessage()]);
        }

        session()->flash('success', 'Adjustment posted.');

        return route('admin.wallet.ledger');
    }
}
