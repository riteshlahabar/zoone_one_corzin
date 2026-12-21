<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewSource;
use Illuminate\Database\Eloquent\Model;

/**
 * The review popup one finished order or booking is still owed. Nothing is
 * fillable: only the ReviewPrompt actions in app/Actions/Engagement write it.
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
        return $this->order_id === null ? ReviewSource::Booking : ReviewSource::Order;
    }

    public function subjectId(): int
    {
        return (int) $this->getAttribute($this->source()->column());
    }
}
