<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\SellerDocumentType;
use RuntimeException;

/**
 * Thrown when a seller tries to replace or withdraw a KYC paper an admin has
 * already verified. That document is the evidence an approval rests on, so it
 * changes by a support decision, never by a re-upload.
 */
final class DocumentLockedException extends RuntimeException
{
    public static function verified(SellerDocumentType $type): self
    {
        return new self(
            "Your {$type->label()} has already been verified and cannot be changed here. Contact support if it is wrong."
        );
    }
}
