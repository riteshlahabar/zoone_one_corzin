<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a guarded delete is refused because live rows reference the record.
 * The screen catches this and offers deactivate instead.
 */
final class DeleteBlockedException extends RuntimeException
{
    /** @param  array<string, int>  $references  label => count */
    private function __construct(
        public readonly string $what,
        public readonly array $references,
        string $message,
    ) {
        parent::__construct($message);
    }

    /** @param  array<string, int>  $references */
    public static function because(string $what, array $references): self
    {
        $parts = [];

        foreach ($references as $label => $count) {
            $parts[] = $count.' '.$label;
        }

        return new self(
            $what,
            $references,
            "This {$what} still has ".implode(', ', $parts).'. Deactivate it instead.',
        );
    }
}
