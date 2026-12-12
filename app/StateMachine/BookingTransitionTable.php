<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\BookingActor;
use App\Enums\BookingStatus;

/**
 * Every legal booking move and who may make it. The only place that says so.
 *
 * | From              | To          | Actor              |
 * |-------------------|-------------|--------------------|
 * | awaiting_provider | confirmed   | provider           |
 * | awaiting_provider | declined    | provider           |
 * | awaiting_provider | cancelled   | customer           |
 * | confirmed         | in_progress | provider           |
 * | confirmed         | cancelled   | customer, provider |
 * | in_progress       | completed   | provider           |
 *
 * The customer may cancel until the provider starts the job (decision card,
 * 05-12-2026), inside the provider's cutoff (BookingChangeGate). The provider
 * may cancel a confirmed booking only when its BookingRules allow it — that
 * check is ProviderCancelBookingAction's. Nothing is refunded because nothing
 * was collected: the only payment method is pay after service.
 */
final class BookingTransitionTable
{
    /** @return array<string, array<string, list<BookingActor>>> from => [to => actors] */
    public static function all(): array
    {
        return [
            // Requirement 7.1 / answer 7: paid online, or cancelled unpaid after 30 minutes.
            BookingStatus::PendingPayment->value => [
                BookingStatus::AwaitingProvider->value => [BookingActor::System],
                BookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::System, BookingActor::Admin],
            ],
            // Requirement 13.2: admin may cancel any open booking, with a reason.
            BookingStatus::AwaitingProvider->value => [
                BookingStatus::AwaitingCustomer->value => [BookingActor::Provider],
                BookingStatus::Confirmed->value => [BookingActor::Provider],
                BookingStatus::Declined->value => [BookingActor::Provider],
                BookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::Admin],
            ],
            // The customer accepts the proposal (confirmed) or declines it (cancelled).
            BookingStatus::AwaitingCustomer->value => [
                BookingStatus::Confirmed->value => [BookingActor::Customer],
                BookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::Provider, BookingActor::Admin],
            ],
            BookingStatus::Confirmed->value => [
                BookingStatus::InProgress->value => [BookingActor::Provider],
                BookingStatus::Cancelled->value => [BookingActor::Customer, BookingActor::Provider, BookingActor::Admin],
            ],
            BookingStatus::InProgress->value => [
                BookingStatus::Completed->value => [BookingActor::Provider],
                BookingStatus::Cancelled->value => [BookingActor::Admin],
            ],
        ];
    }

    public static function allows(BookingStatus $from, BookingStatus $to): bool
    {
        return isset(self::all()[$from->value][$to->value]);
    }

    public static function allowsActor(BookingStatus $from, BookingStatus $to, BookingActor $actor): bool
    {
        return in_array($actor, self::all()[$from->value][$to->value] ?? [], true);
    }

    /** @return list<BookingStatus> where this actor may take a booking next */
    public static function targetsFor(BookingStatus $from, BookingActor $actor): array
    {
        $targets = [];

        foreach (self::all()[$from->value] ?? [] as $to => $actors) {
            if (in_array($actor, $actors, true)) {
                $targets[] = BookingStatus::from($to);
            }
        }

        return $targets;
    }
}
