<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Payment\CustomerPayable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Customer\Payment\Support\PaymentOutcome;

/** `/pay/{reference}`, the address of the old payment page: on to the order or booking itself, which has Pay now. Only its owner. */
final class PayLinkController
{
    public function __invoke(Request $request, string $reference): RedirectResponse
    {
        $payable = CustomerPayable::find($reference, (int) $request->user()->id);
        abort_if($payable === null, 404);

        return redirect()->to(PaymentOutcome::detailsUrl($payable));
    }
}
