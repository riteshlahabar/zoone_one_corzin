<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Concerns;

use App\Support\CustomerLocation;

/**
 * The one way a storefront screen learns where the customer is.
 *
 * Every public listing filters on the same session value, so the read belongs
 * in one place rather than in each screen: home, `/stores`, `/c/{category}`
 * and the service provider directory all ask this and pass the answer
 * straight to a repository.
 *
 * It returns the six digits and nothing else. The centroid is resolved inside
 * the repository, per request — a screen must never carry a coordinate in a
 * property, where the page shows it and a corrected centroid would not reach
 * it. Only Nearby Places also asks CustomerLocation::gps(), to measure.
 * See docs/status/parallel/names.md.
 *
 * Null is not an error. It means the visitor has not chosen a location yet,
 * and every caller must then show everything: an empty storefront is a worse
 * answer than an unfiltered one.
 */
trait ReadsCustomerLocation
{
    /** The chosen pincode, or null to leave a listing unfiltered. */
    protected function locationPincode(): ?string
    {
        return app(CustomerLocation::class)->pincode();
    }
}
