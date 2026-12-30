<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a guarded delete is refused because live rows reference the record.
 * The screen catches this and says what to do instead: deactivate, unless the
 * record has no such switch and the Action gives its own advice.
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
    public static function because(string $what, array $references, string $advice = 'Deactivate it instead.'): self
    {
        $parts = [];

        foreach ($references as $label => $count) {
            $parts[] = $count.' '.$label;
        }

        return new self(
            $what,
            $references,
            "This {$what} still has ".implode(', ', $parts).'. '.$advice,
        );
    }

    /** Refused for a reason other than rows that still use it; $message is shown as written. */
    public static function refused(string $what, string $message): self
    {
        return new self($what, [], $message);
    }
}
