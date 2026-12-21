<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Item;
use App\Support\SellingUnits\UnitQuantity;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * What unit_label was made of: a quantity and one of admin's selling units.
 * Both are null on older free text, services and variations.
 *
 * @mixin Item
 */
trait HasSellingUnit
{
    /** "1.500" from the database reads "1.5", as it was typed. */
    protected function unitQuantity(): Attribute
    {
        return Attribute::get(fn (mixed $value): ?string => $value === null ? null : UnitQuantity::text((string) $value));
    }

    /** Text typed before units came from a list; null when there is none to keep. */
    public function olderUnitText(): ?string
    {
        return $this->selling_unit_id === null && ! $this->isVariable() && (string) $this->unit_label !== ''
            ? (string) $this->unit_label
            : null;
    }
}
