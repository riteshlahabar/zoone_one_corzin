<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a store cannot be opened. Every reason is a named constructor,
 * so the refusals read as one list instead of strings scattered through
 * RegisterSellerAction, and the screen shows the message as it is.
 */
final class RegistrationBlockedException extends RuntimeException
{
    /**
     * The pincode passes the regex but is not in the imported dataset, so
     * there is no centroid to put the store on the map with.
     *
     * Refused rather than stored at 0,0: sellers.lat/lng is what every
     * serviceability check measures from, and a store at the origin is
     * serviceable to nobody while looking perfectly valid in the database.
     */
    public static function pincodeNotMapped(string $pincode): self
    {
        return new self(
            "We do not have {$pincode} on the map yet, so a store cannot be "
            .'placed there. Contact support and we will add it.'
        );
    }

    public static function pincodeOutsideState(string $pincode, string $state): self
    {
        return new self("Pincode {$pincode} is in {$state}. Check the pincode or choose {$state} as the state.");
    }

    /** Admin has switched seller self-signup off. */
    public static function signupClosed(): self
    {
        return new self('New seller registrations are closed at the moment. Please check back later.');
    }

    /** The vertical was deactivated between the form rendering and the submit. */
    public static function categoryUnavailable(): self
    {
        return new self('That business category is no longer available. Choose another.');
    }

    public static function verticalUnavailable(): self
    {
        return new self('That store type is no longer accepting new stores.');
    }

    /**
     * The new store did not come out of the database Pending. Nothing a
     * registrant does causes this — it means the column default or the model's
     * $attributes stopped saying pending, which would let an unapproved store
     * trade. Thrown inside the transaction, so both rows roll back.
     */
    public static function storeNotPending(string $status): self
    {
        return new self(
            'A new store must be created pending approval; this one came out as '
            ."'{$status}'. Registration was refused."
        );
    }
}
