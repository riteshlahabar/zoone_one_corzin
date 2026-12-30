<?php

declare(strict_types=1);

namespace App\Booking;

/** What deleting many slots did: how many are gone, and which stay because of a booking. */
final readonly class SlotDeleteResult
{
    /**
     * @param  list<string>  $kept  how each kept slot is shown, such as "10:00 AM"
     * @param  int  $bookings  on the kept slots together
     * @param  string  $reason  what keeps a slot: "a booking"
     */
    public function __construct(
        public int $deleted,
        public array $kept,
        public int $bookings,
        private string $reason,
    ) {}

    /** No slot was found at all. */
    public function isEmpty(): bool
    {
        return $this->deleted === 0 && $this->kept === [];
    }

    /** "3 slots deleted. 2 slots kept, each has a booking: …"; without $named the kept ones are only counted. */
    public function message(bool $named): string
    {
        $slots = static fn (int $n): string => $n.' '.($n === 1 ? 'slot' : 'slots');
        $one = count($this->kept) === 1;

        return implode(' ', array_filter([
            $this->deleted > 0 ? $slots($this->deleted).' deleted.' : 'No slots deleted.',
            $this->kept === [] ? null : $slots(count($this->kept)).' kept, '.($one ? 'it has ' : 'each has ')
                .$this->reason.($named ? ': '.implode(', ', $this->kept) : '').'.',
            $this->kept === [] || ! $named ? null : 'Switch '.($one ? 'it' : 'them').' off instead: no new bookings, and these stay.',
        ]));
    }
}
