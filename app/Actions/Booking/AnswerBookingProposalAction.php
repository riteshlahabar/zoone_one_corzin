<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Booking\BookingCommission;
use App\Booking\BookingPaymentPosition;
use App\Booking\BundleCommission;
use App\Booking\SlotCalendar;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * The customer accepts the provider's proposal — the new time and price take
 * effect, commission and payout with it, and the booking is confirmed — or
 * declines it, which cancels the booking (decision #56). Nothing changes
 * until the customer answers.
 *
 * A booking already paid for online keeps its price: one proposed before that
 * rule (16-12-2026), or before the payment arrived, is not applied.
 */
final class AnswerBookingProposalAction
{
    use ChangesBookingStatus;

    public function accept(Booking $booking): Booking
    {
        DB::transaction(function () use ($booking): void {
            DB::table('sellers')->where('id', $booking->seller_id)->lockForUpdate()->first();
            $this->assertWaiting($booking->refresh());

            $changes = [];
            $note = null;

            if ($booking->proposed_starts_at !== null) {
                $startsAt = StoredTime::of($booking->proposed_starts_at);
                $max = (int) $booking->duration_max_minutes;

                $calendar = app(SlotCalendar::class);

                if (! $calendar->isFree((int) $booking->seller_id, $startsAt, $max, (int) $booking->id)) {
                    $break = $calendar->breakInTheWay((int) $booking->seller_id, $startsAt, $max, (int) $booking->id);

                    throw new BookingBlockedException(($break ?? 'That time is no longer free.').' Ask the provider for another time.');
                }

                $changes += ['starts_at' => $startsAt, 'ends_at' => $startsAt->addMinutes($max)];
            }

            if ($booking->proposed_price_paise !== null && BookingPaymentPosition::of($booking)->priceIsFixed()) {
                $note = 'Already paid online: the proposed price of '.$booking->proposedPrice()->format().' was not applied.';
            } elseif ($booking->proposed_price_paise !== null) {
                $price = (int) $booking->proposed_price_paise;
                $subtotal = $price + (int) $booking->visit_fee_paise;
                // A coupon never takes more than the new amount.
                $discount = min((int) $booking->discount_paise, $subtotal);
                $changes += [
                    'price_paise' => $price,
                    'discount_paise' => $discount,
                    // Point 78: commission on the confirmed final amount.
                    ...app(BookingCommission::class)->forAgreedPrice($booking, $price, $discount),
                ];

                if ($booking->hasSeveralServices()) {
                    foreach (app(BundleCommission::class)->forAgreedPrice($booking, $price, $discount) as $id => $money) {
                        $booking->services->find($id)->update($money);
                    }
                }
            }

            $booking->forceFill([...$changes, 'proposed_starts_at' => null, 'proposed_price_paise' => null])->save();
            $this->record($booking, BookingEventKind::ProposalAccepted, BookingActor::Customer, $note);
            $this->move($booking, BookingStatus::Confirmed, BookingActor::Customer, BookingEventKind::Confirmed);
        });

        return $booking->refresh();
    }

    public function decline(Booking $booking, ?string $reason = null): Booking
    {
        $this->assertWaiting($booking);
        $reason = trim((string) $reason) ?: 'Declined the provider\'s proposal.';

        $this->record($booking, BookingEventKind::ProposalDeclined, BookingActor::Customer, $reason);

        return $this->move($booking, BookingStatus::Cancelled, BookingActor::Customer, BookingEventKind::Cancelled, $reason);
    }

    private function assertWaiting(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::AwaitingCustomer) {
            throw new BookingBlockedException('There is no proposal waiting for your answer.');
        }
    }
}
