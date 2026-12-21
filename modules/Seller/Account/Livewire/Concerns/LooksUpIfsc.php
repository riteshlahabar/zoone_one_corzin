<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire\Concerns;

use App\Banking\Contracts\IfscDirectory;
use App\Banking\IfscLookup;
use App\Banking\IfscStatus;
use App\Models\SellerBankAccount;
use App\Support\IfscCode;
use Closure;
use Livewire\Attributes\Locked;

/**
 * Fills bank name and branch from the IFSC on the bank details form.
 *
 * Livewire sends one action of a component at a time, so the reply for an
 * older code can never arrive after the one for a newer code.
 */
trait LooksUpIfsc
{
    /** The code the result below is about; the saved code, with no result, when an account is loaded. */
    #[Locked]
    public string $checkedIfsc = '';

    #[Locked]
    public ?IfscStatus $ifscStatus = null;

    #[Locked]
    public string $ifscCity = '';

    /** @var array<string, string> What the last lookup put in the boxes, to tell it from what the seller typed. */
    #[Locked]
    public array $ifscFilled = [];

    /** Called as the seller leaves a changed IFSC box. */
    public function lookUpIfsc(): void
    {
        $ifsc = IfscCode::clean($this->form['ifsc'] ?? '');

        if ($ifsc === $this->checkedIfsc && $this->ifscStatus !== IfscStatus::Unavailable) {
            return;
        }

        $this->clearFilledByIfsc();
        $this->startIfscFrom('');

        if (preg_match(SellerBankAccount::IFSC_PATTERN, $ifsc) !== 1) {
            return;
        }

        $this->resetErrorBag('form.ifsc');
        $lookup = $this->checkIfsc($ifsc);

        if ($lookup->status === IfscStatus::NotFound) {
            $this->addError('form.ifsc', $this->ifscNotFoundMessage());
        }

        if ($lookup->status === IfscStatus::Found) {
            $this->ifscFilled = ['bank_name' => $lookup->bank, 'branch' => $lookup->branch];
            $this->form = [...$this->form, ...$this->ifscFilled];
            $this->resetErrorBag(['form.bank_name', 'form.branch']);
        }
    }

    /** Before a save: a code that was never looked up is checked, but the boxes are left as typed. */
    protected function checkIfscBeforeSave(): void
    {
        $ifsc = (string) $this->form['ifsc'];

        if ($ifsc !== $this->checkedIfsc && preg_match(SellerBankAccount::IFSC_PATTERN, $ifsc) === 1) {
            $this->checkIfsc($ifsc);
        }
    }

    /** Refuses only a code confirmed as unknown. Reads the last result; never asks outside. */
    protected function ifscIsKnown(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === $this->checkedIfsc && $this->ifscStatus === IfscStatus::NotFound) {
                $fail($this->ifscNotFoundMessage());
            }
        };
    }

    /** Forgets any result. A loaded account passes its own code, which then needs no lookup. */
    protected function startIfscFrom(string $ifsc): void
    {
        $this->checkedIfsc = $ifsc;
        $this->ifscStatus = null;
        $this->ifscCity = '';
        $this->ifscFilled = [];
    }

    /** The line beside the IFSC box, or null when there is nothing to say about the code in it. */
    protected function ifscNote(): ?string
    {
        if (($this->form['ifsc'] ?? '') !== $this->checkedIfsc) {
            return null;
        }

        return match ($this->ifscStatus) {
            IfscStatus::Found => $this->ifscCity === '' ? 'Branch found.' : "Branch found in {$this->ifscCity}.",
            IfscStatus::Unavailable => 'We could not check this IFSC just now. Please type the bank name and branch yourself.',
            default => null,
        };
    }

    private function checkIfsc(string $ifsc): IfscLookup
    {
        $lookup = app(IfscDirectory::class)->find($ifsc, 'seller-account:'.$this->sellerAccount()->id);

        $this->checkedIfsc = $ifsc;
        $this->ifscStatus = $lookup->status;
        $this->ifscCity = $lookup->city;

        return $lookup;
    }

    /** The bank and branch of an earlier code go; anything the seller typed or changed stays. */
    private function clearFilledByIfsc(): void
    {
        foreach ($this->ifscFilled as $key => $value) {
            if (($this->form[$key] ?? '') === $value) {
                $this->form[$key] = '';
            }
        }
    }

    private function ifscNotFoundMessage(): string
    {
        return 'IFSC not found. Please check the code.';
    }
}
