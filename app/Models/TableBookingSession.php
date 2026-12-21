<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\IstDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Hours in which a restaurant takes table bookings, every `weekday` (ISO,
 * 1 = Monday): lunch or dinner, IST wall clock.
 */
#[Fillable(['seller_id', 'weekday', 'opens_at', 'closes_at'])]
class TableBookingSession extends Model
{
    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }

    public function label(): string
    {
        return IstDate::time((string) $this->opens_at).' – '.IstDate::time((string) $this->closes_at);
    }
}
