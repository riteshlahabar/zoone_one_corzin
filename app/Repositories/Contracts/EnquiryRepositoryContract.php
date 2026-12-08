<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;

/** Service enquiries. Scoped to the store that received them. */
interface EnquiryRepositoryContract
{
    /** @param string $tab open | answered | all */
    public function inboxQuery(int $sellerId, string $tab = 'open'): Builder;

    public function findForSeller(int $enquiryId, int $sellerId): ?Enquiry;

    public function openCount(int $sellerId): int;

    /** The customer's own latest enquiry about this service, to show its reply. */
    public function latestForCustomer(int $customerId, int $itemId): ?Enquiry;
}
