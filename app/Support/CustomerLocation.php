<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\PincodeCentroid;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Contracts\Session\Session;

/**
 * The customer's chosen location, for the length of a session.
 *
 * Held in the session rather than on the account on purpose: a guest must be
 * able to set one, because the storefront has to be browsable before anybody
 * signs in. It survives navigation, and it is the only thing every listing
 * filters on.
 *
 * **Only the six digits are stored.** The centroid is resolved per request,
 * never cached beside them — so a corrected centroid takes effect at once and
 * no screen can render a coordinate that no longer matches its pincode.
 * Resolve once per request and pass the floats down; do not call `centroid()`
 * once per row of a list.
 */
final class CustomerLocation
{
    public const SESSION_KEY = 'customer.pincode';

    public function __construct(
        private readonly Session $session,
        private readonly PincodeRepositoryContract $pincodes,
    ) {}

    /** The six digits, or null when the customer has not chosen yet. */
    public function pincode(): ?string
    {
        $pincode = (string) $this->session->get(self::SESSION_KEY, '');

        // A session written by an older build, or edited by hand, is ignored
        // rather than trusted — this value reaches a database lookup.
        return Pincode::isValid($pincode) ? $pincode : null;
    }

    public function isSet(): bool
    {
        return $this->pincode() !== null;
    }

    /** @return bool whether it was accepted */
    public function set(string $pincode): bool
    {
        $pincode = Pincode::normalise($pincode);

        if (! Pincode::isValid($pincode)) {
            return false;
        }

        $this->session->put(self::SESSION_KEY, $pincode);

        return true;
    }

    public function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * The centroid of the chosen pincode, or null when none is chosen or the
     * pincode is not in the dataset. Null means "cannot measure" — callers
     * show everything rather than nothing, because an empty storefront is a
     * worse answer than an unfiltered one.
     */
    public function centroid(): ?PincodeCentroid
    {
        $pincode = $this->pincode();

        return $pincode === null ? null : $this->pincodes->centroid($pincode);
    }

    /** "Pimpri, Pune" for the header, or null to show "Select location". */
    public function label(): ?string
    {
        $centroid = $this->centroid();

        if ($centroid !== null) {
            return $centroid->label();
        }

        // Chosen but unknown to the dataset: show the digits rather than
        // pretend nothing is set, because listings ARE filtering on them.
        return $this->pincode();
    }
}
