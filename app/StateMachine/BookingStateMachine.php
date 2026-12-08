<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\BookingActor;
use App\Enums\BookingStatus;
use App\Exceptions\BookingTransitionDeniedException;

/** Asks BookingTransitionTable; the booking actions call assert() before writing. */
final class BookingStateMachine
{
    public function allows(BookingStatus $current, BookingStatus $target, BookingActor $actor): bool
    {
        return BookingTransitionTable::allowsActor($current, $target, $actor);
    }

    public function assert(BookingStatus $current, BookingStatus $target, BookingActor $actor): void
    {
        if (! BookingTransitionTable::allows($current, $target)) {
            throw BookingTransitionDeniedException::from($current, $target);
        }

        if (! BookingTransitionTable::allowsActor($current, $target, $actor)) {
            throw BookingTransitionDeniedException::forActor($current, $target, $actor);
        }
    }

    /** Whether the customer may still cancel, for showing the button at all. */
    public function customerCanCancel(BookingStatus $current): bool
    {
        return $this->allows($current, BookingStatus::Cancelled, BookingActor::Customer);
    }

    /** A reschedule is asked while the booking still holds an upcoming slot. */
    public function customerCanReschedule(BookingStatus $current): bool
    {
        return in_array($current, [BookingStatus::AwaitingProvider, BookingStatus::Confirmed], true);
    }

    /** @return list<BookingStatus> */
    public function next(BookingStatus $current, BookingActor $actor): array
    {
        return BookingTransitionTable::targetsFor($current, $actor);
    }
}
