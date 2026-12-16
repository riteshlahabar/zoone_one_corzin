<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * One pincode's centroid. Thin by design: a lookup row, not a domain entity.
 *
 * Named PincodeCentroid rather than Pincode because App\Support\Pincode is the
 * validation rule, and two classes called Pincode in one import list is a bug
 * waiting to happen. This is the row; that is the rule.
 */
class PincodeCentroid extends Model
{
    protected $table = 'pincodes';

    /** The pincode is the key, and it is a string, not an incrementing int. */
    protected $primaryKey = 'pincode';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * Written by the import command, the seeder and AddSellerPincodeAction,
     * never straight from a form, so the whole row is fillable — but lat/lng
     * are cast, so a string from a CSV cannot end up compared as text.
     */
    protected $fillable = ['pincode', 'lat', 'lng', 'city', 'state'];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /** False for a pincode a seller added that the official list has not placed yet. */
    public function hasLocation(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    /** The admin list's column: whether the pincode is on the map yet. */
    protected function mapLocation(): Attribute
    {
        return Attribute::get(fn (): string => $this->hasLocation() ? 'On the map' : 'No map location yet');
    }

    /** "Pimpri, Pune" — what the header picker shows once a pincode is set. */
    public function label(): string
    {
        return "{$this->city}, {$this->state}";
    }
}
