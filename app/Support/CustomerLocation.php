<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\UserRole;
use App\Models\PincodeCentroid;
use App\Models\User;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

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
        private readonly AddressRepositoryContract $addresses,
    ) {}

    /**
     * The six digits, or null when the customer has not chosen yet.
     *
     * A signed-in customer who has not chosen in this session starts from
     * their default address pincode. "Show everywhere" stores an empty value,
     * which is a choice too, so the default does not creep back.
     */
    public function pincode(): ?string
    {
        $pincode = $this->session->has(self::SESSION_KEY)
            ? (string) $this->session->get(self::SESSION_KEY, '')
            : $this->defaultAddressPincode();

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
        $this->session->put(self::SESSION_KEY, '');
    }

    private function defaultAddressPincode(): string
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->role !== UserRole::Customer) {
            return '';
        }

        return (string) ($this->addresses->defaultForCustomer((int) $user->id)?->pincode ?? '');
    }

    /**
     * The row of the chosen pincode, or null when none is chosen or the
     * pincode is not in the dataset. It names the place; to measure a
     * distance or centre a map, use `point()`.
     */
    public function centroid(): ?PincodeCentroid
    {
        $pincode = $this->pincode();

        return $pincode === null ? null : $this->pincodes->centroid($pincode);
    }

    /**
     * The chosen pincode when it has a map location, else null: "cannot
     * measure", so a screen shows no distance rather than a wrong one.
     */
    public function point(): ?PincodeCentroid
    {
        $centroid = $this->centroid();

        return $centroid?->hasLocation() ? $centroid : null;
    }

    /**
     * The place in words a map search understands: "411001, Pune, Maharashtra".
     * A pincode missing from our list still names itself. Null when none is chosen.
     */
    public function area(): ?string
    {
        $pincode = $this->pincode();

        return $pincode === null ? null : $pincode.', '.($this->centroid()?->label() ?? 'India');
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
