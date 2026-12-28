<?php

declare(strict_types=1);

namespace Modules\Customer\Support\Livewire;

use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Account → Help & Support (`zoone_one_customer_help_support.html`).
 *
 * Quick links, FAQs written against what the storefront really does, and the
 * customer-care contact from Admin → Business settings (config fallback). Read-only: nothing here
 * writes, and no id reaches it.
 *
 * Support tickets are their own page (SupportTickets); this one links to it.
 *
 * Not built from the design yet: booking and returns links (no bookings or
 * returns flow), offer codes.
 */
#[Layout('customer::layouts.app')]
#[Title('Help & Support')]
final class HelpSupport extends Component
{
    public function render(): View
    {
        $customer = Auth::user();
        abort_if($customer === null, 403);

        // Admin → Business settings first; config/support.php is the fallback
        // for a value admin has not set (and still owns the hours).
        $business = app(BusinessSettingRepositoryContract::class)->current();

        return view('customer::support.help', [
            'customer' => $customer,
            'contact' => [
                'email' => (string) ($business->support_email ?: config('support.email', '')),
                'phone' => (string) ($business->support_phone ?: config('support.phone', '')),
                'hours' => (string) config('support.hours', ''),
            ],
        ]);
    }
}
