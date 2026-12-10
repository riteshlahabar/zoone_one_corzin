<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\SellerBookingRule;

/**
 * A provider's cancel / reschedule rules as a value. A store without a saved
 * row gets defaults(), so existing stores and bookings keep working.
 */
final readonly class BookingRules
{
    /** Allowed cutoffs in hours before starts_at; 0 = no cutoff. */
    public const CUTOFF_OPTIONS = [0, 1, 2, 4, 12, 24];

    public const MAX_RESCHEDULES_LIMIT = 5;

    public function __construct(
        public int $cancelCutoffHours = 2,
        public int $rescheduleCutoffHours = 2,
        public int $maxReschedules = 2,
        public bool $providerCanCancel = true,
    ) {}

    public static function defaults(): self
    {
        return new self;
    }

    public static function fromRow(?SellerBookingRule $row): self
    {
        if ($row === null) {
            return self::defaults();
        }

        return new self(
            (int) $row->cancel_cutoff_hours,
            (int) $row->reschedule_cutoff_hours,
            (int) $row->max_reschedules,
            (bool) $row->provider_can_cancel,
        );
    }

    public static function cutoffLabel(int $hours): string
    {
        return match (true) {
            $hours === 0 => 'No cutoff',
            $hours === 1 => '1 hour before',
            default => "{$hours} hours before",
        };
    }

    /** @return list<string> the lines a customer reads before booking or changing */
    public function customerLines(): array
    {
        return [
            $this->cancelCutoffHours === 0
                ? 'Free cancellation until the provider starts the job.'
                : 'Free cancellation up to '.$this->hours($this->cancelCutoffHours).' before the start time.',
            match (true) {
                $this->maxReschedules === 0 => 'This provider does not accept reschedule requests.',
                $this->rescheduleCutoffHours === 0 => 'Up to '.$this->times().' rescheduled per booking, any time before the job starts.',
                default => 'Up to '.$this->times().' rescheduled per booking, until '
                    .$this->hours($this->rescheduleCutoffHours).' before the start time.',
            },
            $this->providerCanCancel
                ? 'The provider may cancel a confirmed booking, and will tell you why.'
                : 'The provider will not cancel once the booking is confirmed.',
        ];
    }

    private function hours(int $n): string
    {
        return $n === 1 ? '1 hour' : "{$n} hours";
    }

    private function times(): string
    {
        return $this->maxReschedules === 1 ? '1 time' : "{$this->maxReschedules} times";
    }
}
