<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\BookingActor;
use App\Enums\BookingStatus;
use RuntimeException;

/** A booking was asked to move somewhere BookingTransitionTable forbids. */
final class BookingTransitionDeniedException extends RuntimeException
{
    public static function from(BookingStatus $current, BookingStatus $target): self
    {
        return new self("A booking that is {$current->label()} cannot become {$target->label()}.");
    }

    public static function forActor(BookingStatus $current, BookingStatus $target, BookingActor $actor): self
    {
        return new self("The {$actor->label()} cannot move a booking from {$current->label()} to {$target->label()}.");
    }
}
