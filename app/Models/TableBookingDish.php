<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One dish ordered with a table, its name and price copied when booked.
 * from_cart: it came from the customer's basket, which it leaves once paid.
 * Written only by PlaceTableBookingAction.
 */
#[Fillable(['table_booking_id', 'item_id', 'name', 'unit_price_paise', 'quantity', 'line_total_paise', 'from_cart'])]
class TableBookingDish extends Model
{
    protected function casts(): array
    {
        return [
            'unit_price_paise' => 'integer',
            'quantity' => 'integer',
            'line_total_paise' => 'integer',
            'from_cart' => 'boolean',
        ];
    }

    public function lineTotal(): Money
    {
        return Money::fromPaise((int) $this->line_total_paise);
    }
}
