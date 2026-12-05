<?php

declare(strict_types=1);

namespace Modules\Admin\Customer\Livewire\Concerns;

use App\Actions\Customer\SetCustomerAccessAction;
use RuntimeException;

/**
 * Blocking and unblocking one customer account.
 *
 * Two methods rather than one toggle, because they are two different clicks
 * with two different consequences and the button an operator presses should
 * say which one it is. A blocked account cannot sign in at all and is signed
 * out of any session it already had, so blocking is never a quiet change.
 *
 * It is reversible, which is why unblocking asks nothing. Blocking asks for a
 * confirmation in the view before it reaches here.
 *
 * Expects the host component to provide customerOrFail().
 */
trait BlocksACustomer
{
    public function blockCustomer(): void
    {
        $this->setAccess(false);
    }

    public function unblockCustomer(): void
    {
        $this->setAccess(true);
    }

    private function setAccess(bool $allowed): void
    {
        $customer = $this->customerOrFail();

        try {
            $updated = app(SetCustomerAccessAction::class)->handle($customer, $allowed);
        } catch (RuntimeException $e) {
            // The Action refuses a non-customer account. The repository already
            // scopes this screen to customers, so reaching here means the row
            // changed role under us rather than that an operator did something.
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash(
            'success',
            $allowed
                ? "{$updated->name} can sign in again."
                : "{$updated->name} is blocked and has been signed out.",
        );
    }
}
