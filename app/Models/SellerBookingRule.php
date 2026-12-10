<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One store's booking rules row. Read it as App\Booking\BookingRules through
 * SellerBookingRuleRepositoryContract; write it through SaveBookingRulesAction.
 */
#[Fillable(['seller_id', 'cancel_cutoff_hours', 'reschedule_cutoff_hours', 'max_reschedules', 'provider_can_cancel'])]
class SellerBookingRule extends Model
{
    protected function casts(): array
    {
        return [
            'cancel_cutoff_hours' => 'integer',
            'reschedule_cutoff_hours' => 'integer',
            'max_reschedules' => 'integer',
            'provider_can_cancel' => 'boolean',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
