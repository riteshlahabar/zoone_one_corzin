<?php

declare(strict_types=1);

namespace App\Enums;

use App\Support\BusinessName;

/** One line on the tracking screen's "Booking activity" list. */
enum BookingEventKind: string
{
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Started = 'started';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case ProviderCancelled = 'provider_cancelled';
    case RescheduleRequested = 'reschedule_requested';
    case RescheduleApproved = 'reschedule_approved';
    case RescheduleDeclined = 'reschedule_declined';
    case ChangeProposed = 'change_proposed';
    case ProposalAccepted = 'proposal_accepted';
    case ProposalDeclined = 'proposal_declined';

    case Paid = 'paid';

    case AdminCancelled = 'admin_cancelled';

    public function title(): string
    {
        return match ($this) {
            self::Placed => 'Booking request received',
            self::Confirmed => 'Provider confirmed',
            self::Declined => 'Provider declined',
            self::Started => 'Service started',
            self::Completed => 'Service completed',
            self::Cancelled => 'Booking cancelled',
            self::ProviderCancelled => 'Cancelled by provider',
            self::RescheduleRequested => 'Reschedule requested',
            self::RescheduleApproved => 'Reschedule approved',
            self::RescheduleDeclined => 'Reschedule declined',
            self::ChangeProposed => 'Provider proposed a change',
            self::ProposalAccepted => 'Customer accepted the proposal',
            self::ProposalDeclined => 'Customer declined the proposal',
            self::Paid => 'Payment received',
            self::AdminCancelled => 'Cancelled by '.BusinessName::current(),
        };
    }
}
