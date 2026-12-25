<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;

/**
 * Every legal move of a lodging booking and who may make it.
 *
 * | From            | To        | Actor            |
 * |-----------------|-----------|------------------|
 * | pending_payment | requested | system (paid)    |
 * | pending_payment | cancelled | customer, system |
 * | requested       | confirmed | provider         |
 * | requested       | rejected  | provider         |
 * | requested       | cancelled | customer         |
 * | confirmed       | cancelled | customer         |
 *
 * Until when the customer may is App\Lodging\LodgingCancelWindow's to say.
 */
final class LodgingBookingStateMachine
{
    /** @return array<string, array<string, list<BookingActor>>> from => [to => actors] */
    private function table(): array
    {
        return [
            LodgingBookingStatus::PendingPayment->value => [
                LodgingBookingStatus::Requested->value => [BookingActor::System],
                LodgingBookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::System],
            ],
            LodgingBookingStatus::Requested->value => [
                LodgingBookingStatus::Confirmed->value => [BookingActor::Provider],
                LodgingBookingStatus::Rejected->value => [BookingActor::Provider],
                LodgingBookingStatus::Cancelled->value => [BookingActor::Customer],
            ],
            LodgingBookingStatus::Confirmed->value => [
                LodgingBookingStatus::Cancelled->value => [BookingActor::Customer],
            ],
        ];
    }

    public function allows(LodgingBookingStatus $current, LodgingBookingStatus $target, BookingActor $actor): bool
    {
        return in_array($actor, $this->table()[$current->value][$target->value] ?? [], true);
    }

    public function assert(LodgingBookingStatus $current, LodgingBookingStatus $target, BookingActor $actor): void
    {
        if (! $this->allows($current, $target, $actor)) {
            throw new LodgingRefusedException(
                "This booking is now “{$current->label()}”, so it cannot be moved to “{$target->label()}”.", 'status',
            );
        }
    }
}
