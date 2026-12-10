<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Booking\BookingRules;
use App\Exceptions\BookingBlockedException;
use App\Models\SellerBookingRule;

/**
 * Saves one store's booking rules. The seller id comes from the signed-in
 * store, never the request. Values outside the allowed options are refused
 * here too, so a tampered form cannot store a 999-hour cutoff.
 */
final class SaveBookingRulesAction
{
    public function handle(int $sellerId, BookingRules $rules): BookingRules
    {
        foreach (['cancelCutoffHours' => $rules->cancelCutoffHours, 'rescheduleCutoffHours' => $rules->rescheduleCutoffHours] as $field => $hours) {
            if (! in_array($hours, BookingRules::CUTOFF_OPTIONS, true)) {
                throw new BookingBlockedException('Choose one of the listed cutoffs.', $field);
            }
        }

        if ($rules->maxReschedules < 0 || $rules->maxReschedules > BookingRules::MAX_RESCHEDULES_LIMIT) {
            throw new BookingBlockedException('Choose between 0 and '.BookingRules::MAX_RESCHEDULES_LIMIT.' reschedules.', 'maxReschedules');
        }

        SellerBookingRule::query()->updateOrCreate(['seller_id' => $sellerId], [
            'cancel_cutoff_hours' => $rules->cancelCutoffHours,
            'reschedule_cutoff_hours' => $rules->rescheduleCutoffHours,
            'max_reschedules' => $rules->maxReschedules,
            'provider_can_cancel' => $rules->providerCanCancel,
        ]);

        return $rules;
    }
}
