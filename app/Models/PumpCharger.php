<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PumpChargerType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One EV charger of a petrol pump. Written only by app/Actions/Pump. */
#[Fillable(['seller_id', 'place_id', 'type', 'power_kw', 'connector', 'typical_use', 'is_available', 'is_active'])]
class PumpCharger extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_available' => true, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'type' => PumpChargerType::class,
            'power_kw' => 'float',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function title(): string
    {
        return "{$this->type->label()} {$this->power()} kW";
    }

    /** "7.4", "30". */
    public function power(): string
    {
        return (string) (float) $this->power_kw;
    }
}
