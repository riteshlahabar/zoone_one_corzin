<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire\Concerns;

use App\Actions\Booking\ProviderCancelBookingAction;
use App\Booking\BookingPaymentPosition;
use App\Enums\BookingStatus;
use App\Exceptions\BookingTransitionDeniedException;
use App\Models\Booking;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;
use Illuminate\Validation\ValidationException;
use Modules\Seller\Shell\CurrentStore;

/**
 * "Cancel booking" on the seller detail screen. Shown only for a confirmed
 * booking when the store's rules allow it; ProviderCancelBookingAction
 * re-checks ownership, the rule and the status before writing.
 */
trait CancelsAsProvider
{
    public bool $cancelling = false;

    public string $cancelReason = '';

    public function startCancel(): void
    {
        $this->cancelling = $this->providerMayCancel($this->booking());
    }

    public function stopCancel(): void
    {
        $this->reset('cancelling', 'cancelReason');
        $this->resetValidation('cancelReason');
    }

    public function cancelBooking(ProviderCancelBookingAction $cancel): void
    {
        $min = ProviderCancelBookingAction::REASON_MIN;
        $max = ProviderCancelBookingAction::REASON_MAX;

        try {
            $this->validate(['cancelReason' => ['required', 'string', "min:{$min}", "max:{$max}"]], [
                'cancelReason.required' => 'Tell the customer why you are cancelling.',
                'cancelReason.min' => "Write at least {$min} characters so the customer understands.",
                'cancelReason.max' => "Keep the reason under {$max} characters.",
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: 'cancelReason');

            throw $e;
        }

        try {
            $cancelled = $cancel->handle($this->booking(), (int) app(CurrentStore::class)->orFail()->id, $this->cancelReason);
        } catch (BookingTransitionDeniedException $e) {
            session()->now('error', $e->getMessage());

            return;
        }

        $this->reset('cancelling', 'cancelReason');
        session()->flash('success', 'Booking cancelled. The customer sees your reason and the slot is free again. '
            .BookingPaymentPosition::of($cancelled)->afterCancellingForStaff());
        $this->redirectRoute('seller.booking.show', ['id' => $this->bookingId], navigate: true);
    }

    private function providerMayCancel(Booking $booking): bool
    {
        return $booking->status === BookingStatus::Confirmed
            && app(SellerBookingRuleRepositoryContract::class)->forSeller((int) $booking->seller_id)->providerCanCancel;
    }
}
