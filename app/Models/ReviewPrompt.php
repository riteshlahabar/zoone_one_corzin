<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewSource;
use Illuminate\Database\Eloquent\Model;

/**
 * The review popup one finished order, booking or table booking is still
 * owed. Nothing is fillable: only the ReviewPrompt actions in
 * app/Actions/Engagement write it.
 */
class ReviewPrompt extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function source(): ReviewSource
    {
        return match (true) {
            $this->order_id !== null => ReviewSource::Order,
            $this->table_booking_id !== null => ReviewSource::TableBooking,
            default => ReviewSource::Booking,
        };
    }

    public function subjectId(): int
    {
        return (int) $this->getAttribute($this->source()->column());
    }
}
