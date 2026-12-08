<?php

declare(strict_types=1);

namespace App\StateMachine;

use App\Enums\BookingActor;
use App\Enums\BookingStatus;

/**
 * Every legal booking move and who may make it. The only place that says so.
 *
 * | From              | To          | Actor    |
 * |-------------------|-------------|----------|
 * | awaiting_provider | confirmed   | provider |
 * | awaiting_provider | declined    | provider |
 * | awaiting_provider | cancelled   | customer |
 * | confirmed         | in_progress | provider |
 * | confirmed         | cancelled   | customer |
 * | in_progress       | completed   | provider |
 *
 * The customer may cancel free until the provider starts the job (decision
 * card, 05-12-2026). Nothing is refunded because nothing was collected: the
 * only payment method is pay after service.
 */
final class BookingTransitionTable
{
    /** @return array<string, array<string, BookingActor>> from => [to => actor] */
    public static function all(): array
    {
        return [
            BookingStatus::AwaitingProvider->value => [
                BookingStatus::Confirmed->value => BookingActor::Provider,
                BookingStatus::Declined->value => BookingActor::Provider,
                BookingStatus::Cancelled->value => BookingActor::Customer,
            ],
            BookingStatus::Confirmed->value => [
                BookingStatus::InProgress->value => BookingActor::Provider,
                BookingStatus::Cancelled->value => BookingActor::Customer,
            ],
            BookingStatus::InProgress->value => [
                BookingStatus::Completed->value => BookingActor::Provider,
            ],
        ];
    }

    public static function allows(BookingStatus $from, BookingStatus $to): bool
    {
        return isset(self::all()[$from->value][$to->value]);
    }

    public static function allowsActor(BookingStatus $from, BookingStatus $to, BookingActor $actor): bool
    {
        return (self::all()[$from->value][$to->value] ?? null) === $actor;
    }

    /** @return list<BookingStatus> where this actor may take a booking next */
    public static function targetsFor(BookingStatus $from, BookingActor $actor): array
    {
        $targets = [];

        foreach (self::all()[$from->value] ?? [] as $to => $who) {
            if ($who === $actor) {
                $targets[] = BookingStatus::from($to);
            }
        }

        return $targets;
    }
}
