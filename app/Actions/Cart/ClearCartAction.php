<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Models\Cart;
use Illuminate\Support\Facades\DB;

/**
 * Empty a basket completely — the customer abandoning it. The cart row goes,
 * not an empty cart left sitting in the basket list. (A placed order removes
 * only its own lines: RemoveBoughtLinesAction.)
 *
 * cart_lines cascades on the delete, so the lines go with it in one statement
 * rather than one per line.
 */
final class ClearCartAction
{
    public function handle(Cart $cart): void
    {
        DB::transaction(fn () => $cart->delete());
    }
}
