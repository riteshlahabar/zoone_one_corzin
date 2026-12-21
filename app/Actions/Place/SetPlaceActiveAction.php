<?php

declare(strict_types=1);

namespace App\Actions\Place;

use App\Models\Place;
use RuntimeException;

/** Shows a nearby place on the storefront, or hides it. */
final class SetPlaceActiveAction
{
    public function handle(Place $place, bool $active): void
    {
        if ($active && blank($place->image_path)) {
            throw new RuntimeException("Add a main photo to \"{$place->name}\" first, then activate it.");
        }

        $place->update(['is_active' => $active]);
    }
}
