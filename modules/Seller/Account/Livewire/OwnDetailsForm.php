<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use Illuminate\Contracts\View\View;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Account\Livewire\Concerns\EditsOwnDetails;

/**
 * "Your details" on the Account status screen, for a seller who cannot open
 * My store → Profile yet: KYC pending or rejected, or no store. A wrong email
 * or mobile must be correctable while ZooneOne is still deciding.
 */
final class OwnDetailsForm extends ResourceForm
{
    use EditsOwnDetails;

    /** Checked on every request; the Account status screen is the owner's alone too. */
    public function boot(): void
    {
        abort_unless(app(PanelGate::class)->isOwner(), 403);
    }

    public function mount(): void
    {
        $this->form = $this->ownDetailsValues();
    }

    public function render(): View
    {
        return view('seller-account::partials.own-details', ['config' => $this->formConfig()]);
    }

    public function submit(): mixed
    {
        $this->tidyOwnDetails();

        return parent::submit();
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Your details')->fields($this->ownDetailsFields())->submitLabel('Save details');
    }

    protected function rules(): array
    {
        return $this->ownDetailsRules();
    }

    protected function validationMessages(): array
    {
        return $this->ownDetailsMessages();
    }

    protected function persist(): ?string
    {
        $this->saveOwnDetails();
        session()->flash('success', 'Your details saved.');

        return route('seller.status');
    }
}
