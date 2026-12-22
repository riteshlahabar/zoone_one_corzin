<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;

/**
 * Every legal move of a table booking and who may make it.
 *
 * | From            | To        | Actor                     |
 * |-----------------|-----------|---------------------------|
 * | pending_payment | requested | system (paid)             |
 * | pending_payment | cancelled | customer, system, admin   |
 * | requested       | confirmed | provider                  |
 * | requested       | rejected  | provider                  |
 * | requested       | cancelled | customer, admin           |
 * | confirmed       | arrived   | provider                  |
 * | confirmed       | no_show   | provider                  |
 * | confirmed       | cancelled | customer, provider, admin |
 * | arrived         | completed | provider                  |
 *
 * A changed time is not a move here: ChangeTableBookingTimeAction puts the
 * booking back to what a new one would get.
 */
final class TableBookingStateMachine
{
    /** @return array<string, array<string, list<BookingActor>>> from => [to => actors] */
    private function table(): array
    {
        return [
            TableBookingStatus::PendingPayment->value => [
                TableBookingStatus::Requested->value => [BookingActor::System],
                TableBookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::System, BookingActor::Admin],
            ],
            TableBookingStatus::Requested->value => [
                TableBookingStatus::Confirmed->value => [BookingActor::Provider],
                TableBookingStatus::Rejected->value => [BookingActor::Provider],
                TableBookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::Admin],
            ],
            TableBookingStatus::Confirmed->value => [
                TableBookingStatus::Arrived->value => [BookingActor::Provider],
                TableBookingStatus::NoShow->value => [BookingActor::Provider],
                TableBookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::Provider, BookingActor::Admin],
            ],
            TableBookingStatus::Arrived->value => [
                TableBookingStatus::Completed->value => [BookingActor::Provider],
            ],
        ];
    }

    public function allows(TableBookingStatus $current, TableBookingStatus $target, BookingActor $actor): bool
    {
        return in_array($actor, $this->table()[$current->value][$target->value] ?? [], true);
    }

    public function assert(TableBookingStatus $current, TableBookingStatus $target, BookingActor $actor): void
    {
        if (! $this->allows($current, $target, $actor)) {
            throw new TableBookingRefusedException(
                "This booking is now “{$current->label()}”, so it cannot be moved to “{$target->label()}”.", 'status',
            );
        }
    }
}
