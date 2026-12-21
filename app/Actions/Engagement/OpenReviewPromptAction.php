<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewSource;
use App\Models\Booking;
use App\Models\Order;
use App\Models\ReviewPrompt;

/**
 * An order was delivered or a booking completed: its customer is owed the
 * review popup. Called inside the transaction that moves the status.
 */
final class OpenReviewPromptAction
{
    public function handle(Order|Booking $finished): void
    {
        $source = $finished instanceof Order ? ReviewSource::Order : ReviewSource::Booking;
        $now = now();

        // Unique per order and per booking, so a repeat leaves the first row alone.
        ReviewPrompt::query()->insertOrIgnore([
            'customer_id' => (int) $finished->customer_id,
            $source->column() => (int) $finished->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
