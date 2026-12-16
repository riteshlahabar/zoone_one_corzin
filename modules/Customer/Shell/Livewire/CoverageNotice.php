<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Livewire;

use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\CustomerLocation;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * "No seller is available for pincode {pincode} yet." — under the header on every
 * storefront screen, when the chosen pincode has no covering seller.
 *
 * One indexed query, and only when a pincode is chosen. "Change pincode"
 * opens the header's location panel; it owns no state of its own.
 */
final class CoverageNotice extends Component
{
    public function render(): View
    {
        $pincode = app(CustomerLocation::class)->pincode();

        $uncovered = $pincode !== null
            && app(ServingStoreRepositoryContract::class)->idsServingPincode($pincode) === [];

        return view('customer::shell.coverage-notice', [
            'message' => $uncovered ? Pincode::noSellerMessage((string) $pincode) : null,
        ]);
    }
}
