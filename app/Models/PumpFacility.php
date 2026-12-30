<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One facility of a petrol pump and whether it can be used now. Written only by app/Actions/Pump. */
#[Fillable(['seller_id', 'place_id', 'facility', 'status', 'is_active'])]
class PumpFacility extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'facility' => PumpFacilityType::class,
            'status' => PumpFacilityStatus::class,
            'is_active' => 'boolean',
        ];
    }

    public function title(): string
    {
        return $this->facility->label();
    }
}
