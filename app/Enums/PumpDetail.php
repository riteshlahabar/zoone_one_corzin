<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\PumpCharger;
use App\Models\PumpFacility;
use App\Models\PumpFuel;
use App\Models\PumpPhoto;
use Illuminate\Database\Eloquent\Model;

/** The four lists a petrol pump keeps. */
enum PumpDetail: string
{
    case Fuel = 'fuel';
    case Charger = 'charger';
    case Facility = 'facility';
    case Photo = 'photo';

    /** @return class-string<Model> */
    public function model(): string
    {
        return match ($this) {
            self::Fuel => PumpFuel::class,
            self::Charger => PumpCharger::class,
            self::Facility => PumpFacility::class,
            self::Photo => PumpPhoto::class,
        };
    }

    public function noun(): string
    {
        return match ($this) {
            self::Fuel => 'fuel price',
            self::Charger => 'EV charger',
            self::Facility => 'facility',
            self::Photo => 'photo',
        };
    }
}
