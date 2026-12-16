<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\BookingActor;
use App\Enums\BookingStatus;
use App\Support\IstDate;
use DateTimeInterface;
use RuntimeException;

/** A booking was asked to move somewhere BookingTransitionTable forbids. */
final class BookingTransitionDeniedException extends RuntimeException
{
    public static function from(BookingStatus $current, BookingStatus $target): self
    {
        return new self("A booking that is {$current->label()} cannot become {$target->label()}.");
    }

    /** Work cannot be recorded as started or done on a day that has not come. */
    public static function beforeServiceDay(DateTimeInterface $startsAt, string $verb): self
    {
        return new self('This booking is for '.IstDate::date($startsAt).". You can {$verb} the job from that day.");
    }

    public static function forActor(BookingStatus $current, BookingStatus $target, BookingActor $actor): self
    {
        return new self("The {$actor->label()} cannot move a booking from {$current->label()} to {$target->label()}.");
    }
}
