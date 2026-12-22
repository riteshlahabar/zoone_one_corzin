<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewSource;
use App\Models\Booking;
use App\Models\Order;
use App\Models\ReviewPrompt;
use Illuminate\Database\QueryException;

/**
 * An order was delivered or a booking completed: its customer is owed the
 * review popup. Called inside the transaction that moves the status.
 */
final class OpenReviewPromptAction
{
    /** SQLSTATE of a missing table on MySQL. */
    private const NO_TABLE = '42S02';

    public function handle(Order|Booking $finished): void
    {
        $source = $finished instanceof Order ? ReviewSource::Order : ReviewSource::Booking;
        $now = now();

        // Unique per order and per booking, so a repeat leaves the first row alone.
        try {
            ReviewPrompt::query()->insertOrIgnore([
                'customer_id' => (int) $finished->customer_id,
                $source->column() => (int) $finished->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $e) {
            // New code, migration still to run: the delivery stands, without a popup.
            // Anything else (a deadlock undoes the whole transaction) must fail.
            throw_unless($this->isMissingTable($e), $e);
            report($e);
        }
    }

    /** SQLite reports a missing table as a general error, so its message is read too. */
    private function isMissingTable(QueryException $e): bool
    {
        return $e->getCode() === self::NO_TABLE || str_contains($e->getMessage(), 'no such table: review_prompts');
    }
}
