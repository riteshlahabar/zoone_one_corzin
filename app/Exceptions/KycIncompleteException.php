<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\SellerDocumentType;
use RuntimeException;

/** Thrown when a store is approved before its required KYC is verified. */
final class KycIncompleteException extends RuntimeException
{
    /** @param  list<array{type: SellerDocumentType, uploaded: bool}>  $unmet */
    public static function for(array $unmet): self
    {
        $items = array_map(
            fn (array $row): string => $row['type']->label().($row['uploaded'] ? ' (uploaded, not verified)' : ' (not uploaded)'),
            $unmet,
        );

        return new self('KYC is compulsory. Before approving, verify: '.implode(', ', $items).'.');
    }
}
