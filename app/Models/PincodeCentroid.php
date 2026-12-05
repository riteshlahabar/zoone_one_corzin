<?php

declare(strict_types=1);

namespace App\Models;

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
     * Written only by the import command and the seeder, never from a form,
     * so the whole row is fillable — but lat/lng are cast, so a string from a
     * CSV cannot end up compared as text against sellers' decimals.
     */
    protected $fillable = ['pincode', 'lat', 'lng', 'city', 'state'];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /** "Pimpri, Pune" — what the header picker shows once a pincode is set. */
    public function label(): string
    {
        return "{$this->city}, {$this->state}";
    }
}
