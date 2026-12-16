<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PayoutLine;
use App\Models\SellerLedgerEntry;
use App\Repositories\Contracts\BookingRepositoryContract;
use Illuminate\Support\Collection;

/**
 * Finds bookings whose stored money is not what BookingCommission gives for
 * their price. Until 16-12-2026 accepting a quotation or a revised price left
 * the old commission and payout on the booking. It only reads: what to do
 * about a booking found here is the owner's decision.
 */
final class BookingMoneyAudit
{
    public const UNBALANCED = 'Commission and payout do not add up to the total';

    public const COMMISSION = 'Commission differs (GST was counted, or the GST rate or flat fee changed since)';

    public const PAID_ONLINE = 'Paid online differs from the total';

    public function __construct(
        private readonly BookingRepositoryContract $bookings,
        private readonly BookingCommission $commission,
    ) {}

    /**
     * @return Collection<int, array{booking: Booking, expected: array<string, int>, paid_online: ?int, wallet: ?SellerLedgerEntry, settled: bool, reasons: list<string>}>
     */
    public function findings(): Collection
    {
        $findings = collect();

        $this->bookings->agreedQuery()->chunkById(200, function (Collection $chunk) use ($findings): void {
            $ids = $chunk->modelKeys();
            $paid = Payment::query()->whereIn('booking_id', $ids)->captured()->get()
                ->filter(fn (Payment $p): bool => $p->isOnline())->groupBy('booking_id');
            $wallet = SellerLedgerEntry::query()->whereIn('booking_id', $ids)->get()->keyBy('booking_id');
            $settled = PayoutLine::query()->whereIn('booking_id', $ids)->pluck('booking_id')->flip();

            foreach ($chunk as $booking) {
                $expected = $this->commission->forAgreedPrice($booking, (int) $booking->price_paise, (int) $booking->discount_paise);
                $paidOnline = isset($paid[$booking->id]) ? (int) $paid[$booking->id]->sum('amount_paise') : null;
                $reasons = $this->reasons($booking, $expected, $paidOnline);

                if ($reasons !== []) {
                    $findings->push([
                        'booking' => $booking, 'expected' => $expected, 'paid_online' => $paidOnline,
                        'wallet' => $wallet->get($booking->id), 'settled' => $settled->has($booking->id), 'reasons' => $reasons,
                    ]);
                }
            }
        });

        return $findings;
    }

    /**
     * @param  array<string, int>  $expected
     * @return list<string>
     */
    private function reasons(Booking $booking, array $expected, ?int $paidOnline): array
    {
        $commission = (int) $booking->commission_paise;
        $balanced = $commission + (int) $booking->seller_payout_paise === (int) $booking->total_paise;

        return array_values(array_filter([
            $balanced ? null : self::UNBALANCED,
            $balanced && $commission !== $expected['commission_paise'] ? self::COMMISSION : null,
            $paidOnline !== null && $paidOnline !== (int) $booking->total_paise ? self::PAID_ONLINE : null,
        ]));
    }
}
