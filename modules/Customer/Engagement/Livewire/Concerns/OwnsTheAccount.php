<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The signed-in customer, re-resolved on every call rather than held as a
 * property — a model on a Livewire component round-trips through the browser.
 * EnsureCustomer already refused a guest; the abort is the belt to its braces.
 */
trait OwnsTheAccount
{
    protected function customer(): User
    {
        $customer = Auth::user();

        abort_if($customer === null, 403);

        return $customer;
    }

    protected function customerId(): int
    {
        return (int) $this->customer()->id;
    }
}
