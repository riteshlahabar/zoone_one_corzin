<?php

declare(strict_types=1);

namespace App\Actions\Gst;

use App\Models\GstRate;

/**
 * Create or edit a GST slab. Safe to edit in place: every order line keeps
 * the rate it was sold at, so a change only affects new orders.
 */
final class SaveGstRateAction
{
    /** @param  string  $percent  e.g. "18" or "2.5", validated by the screen */
    public function handle(string $name, string $percent, bool $isActive, ?GstRate $rate = null): GstRate
    {
        $rate ??= new GstRate;
        $rate->fill([
            'name' => trim($name),
            'rate_bps' => (int) round(((float) $percent) * 100),
            'is_active' => $isActive,
        ])->save();

        return $rate;
    }
}
