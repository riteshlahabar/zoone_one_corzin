<?php

declare(strict_types=1);

namespace Modules\Customer\Support\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Account → Help & Support (`zoone_one_customer_help_support.html`).
 *
 * Quick links, FAQs written against what the storefront really does, and the
 * customer-care contact from config/support.php. Read-only: nothing here
 * writes, and no id reaches it.
 *
 * Not built from the design yet: support tickets (waiting on who answers
 * them), booking and returns links (no bookings or returns flow), offer codes.
 */
#[Layout('customer::layouts.app')]
#[Title('Help & Support — ZOONE ONE')]
final class HelpSupport extends Component
{
    public function render(): View
    {
        $customer = Auth::user();
        abort_if($customer === null, 403);

        return view('customer::support.help', [
            'customer' => $customer,
            'contact' => [
                'email' => (string) config('support.email', ''),
                'phone' => (string) config('support.phone', ''),
                'hours' => (string) config('support.hours', ''),
            ],
        ]);
    }
}
