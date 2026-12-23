<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Vendor sign-in, two ways, mobile first, like the customer one (owner,
 * 22/12/2026): a code on WhatsApp (the MobileCodeSignIn child) or a code by
 * email (the EmailCodeSignIn child; owner, 23/12/2026: no password here).
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Vendor Login'])]
final class Login extends Component
{
    /** Where the code goes: 'mobile' or 'email'. In the address so links can pick one. */
    #[Url(except: 'mobile')]
    public string $via = 'mobile';

    /** Not updatedVia(): that would wipe the refusal EnsureSellerRole sent along. */
    public function mount(): void
    {
        $this->keepKnownVia();
    }

    public function render(): View
    {
        return view('seller-auth::login');
    }

    /** The Mobile number | Email switch. */
    public function updatedVia(): void
    {
        $this->keepKnownVia();
        $this->resetValidation();
    }

    /** Anything but 'email' reads as mobile. */
    private function keepKnownVia(): void
    {
        $this->via = $this->via === 'email' ? 'email' : 'mobile';
    }
}
