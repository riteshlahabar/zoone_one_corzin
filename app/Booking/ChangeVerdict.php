<?php

declare(strict_types=1);

namespace App\Booking;

/**
 * Whether the customer may make one change now. `notice` is set only when a
 * provider rule (cutoff or limit) closed it; a status that never allowed the
 * change (completed, cancelled…) has no notice, the status says enough.
 */
final readonly class ChangeVerdict
{
    private function __construct(public bool $allowed, public ?string $notice) {}

    public static function allow(): self
    {
        return new self(true, null);
    }

    public static function byStatus(): self
    {
        return new self(false, null);
    }

    public static function closed(string $notice): self
    {
        return new self(false, $notice);
    }
}
