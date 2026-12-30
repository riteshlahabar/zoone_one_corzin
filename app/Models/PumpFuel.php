<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PumpFuelType;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** The price of one fuel at one petrol pump. Written only by app/Actions/Pump; `priced_at` is when the price last changed. */
#[Fillable(['seller_id', 'place_id', 'fuel', 'price_paise', 'is_available', 'priced_at', 'is_active'])]
class PumpFuel extends Model
{
    use StoresRupees;

    protected const RUPEE_COLUMNS = ['price_paise' => 'price'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_available' => true, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'fuel' => PumpFuelType::class,
            'is_available' => 'boolean',
            'priced_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function title(): string
    {
        return $this->fuel->label();
    }

    public function price(): Money
    {
        return Money::fromPaise((int) $this->price_paise);
    }
}
