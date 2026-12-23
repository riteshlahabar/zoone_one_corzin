<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Actions\Booking\Data\PlaceBookingData;
use App\Actions\Booking\PlaceBookingAction;
use App\Enums\BookingStatus;
use App\Enums\ServiceLocation;
use App\Exceptions\BookingBlockedException;
use App\Models\Item;
use App\Payment\OnlinePayments;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Customer\Payment\Livewire\Concerns\TakesPayment;
use Modules\Customer\Service\Support\BookingDraft;

/**
 * `/book/{id}/review` — step 4: everything chosen, the price breakdown and
 * the payment method. Pay after service is the only live method; UPI and
 * card show as coming soon until Razorpay lands. Confirm hands the draft to
 * PlaceBookingAction, which re-reads every price and re-checks the slot.
 */
#[Layout('customer::layouts.app')]
final class BookingCheckout extends Component
{
    use Concerns\AppliesBookingCoupon;
    use Concerns\ReportsBookingErrors;
    use Concerns\ResolvesPublicService;
    use TakesPayment;

    public int $serviceId;

    /** Requirement 7.1: pay online when booking. */
    public bool $payOnline = false;

    public function mount(int $id, BookingDraft $draft): mixed
    {
        $this->serviceId = $id;
        $this->service();

        if (! $draft->hasDetails($id)) {
            return $this->redirectRoute('customer.book', ['id' => $id], navigate: true);
        }

        if ($draft->startsAt($id) === null) {
            return $this->redirectRoute('customer.book.time', ['id' => $id], navigate: true);
        }

        $this->applyPendingCoupon();

        return null;
    }

    public function confirm(PlaceBookingAction $place, BookingDraft $draft): mixed
    {
        // Already booked: its payment is open on this page.
        if ($this->payReference !== null) {
            return null;
        }

        $service = $this->service();
        $saved = $draft->get($service->id);
        $notes = trim(implode("\n", array_filter([$saved['notes'] ?? null, isset($saved['schedule_note']) ? 'Timing: '.$saved['schedule_note'] : null])));

        try {
            $booking = $place->handle(new PlaceBookingData(
                customerId: (int) Auth::id(),
                serviceId: $service->id,
                packageId: (int) $draft->packageId($service->id),
                location: $draft->location($service->id) ?? ServiceLocation::AtCustomer,
                addressId: isset($saved['address_id']) ? (int) $saved['address_id'] : null,
                startsAt: $draft->startsAt($service->id),
                answers: array_map('strval', (array) ($saved['answers'] ?? [])),
                notes: $notes === '' ? null : $notes,
                couponCode: $this->appliedCode(),
                payOnline: $this->payOnline && $this->canPayOnline($service),
            ));
        } catch (BookingBlockedException $e) {
            $this->showBlocked($e);

            return null;
        }

        $draft->forget($service->id);

        if ($booking->status === BookingStatus::PendingPayment) {
            $this->openPayment((string) $booking->reference);

            return null;
        }

        return $this->redirectRoute('customer.booking.confirmation', ['id' => $booking->id], navigate: true);
    }

    public function render(BookingDraft $draft, AddressRepositoryContract $addresses, ReviewRepositoryContract $reviews, ServiceRepositoryContract $services): View
    {
        $service = $this->service();
        $saved = $draft->get($service->id);
        $package = $service->packages->firstWhere('id', $draft->packageId($service->id)) ?? $service->packages->first();
        $location = $draft->location($service->id) ?? ServiceLocation::AtCustomer;
        $fee = $location === ServiceLocation::AtCustomer ? (int) $service->visit_fee_paise : 0;
        $coupon = $this->couponQuote($service);
        $answers = [];

        foreach ($services->questionsForCategory((int) $service->category_id) as $question) {
            if (($saved['answers'][$question->id] ?? '') !== '') {
                $answers[] = $saved['answers'][$question->id];
            }
        }

        return view('customer::service.booking-checkout', [
            'service' => $service,
            'package' => $package,
            'location' => $location,
            'startsAt' => $draft->startsAt($service->id),
            'address' => isset($saved['address_id']) ? $addresses->findForCustomer((int) $saved['address_id'], (int) Auth::id()) : null,
            'answers' => $answers,
            'fee' => $fee,
            'total' => (int) $package->price_paise + $fee - ($coupon?->discount->toPaise() ?? 0),
            'coupon' => $coupon,
            'offers' => $this->couponOffers($service),
            'rating' => $reviews->ratingForSeller((int) $service->seller_id),
            'canPayOnline' => $this->canPayOnline($service),
            'simulated' => app(OnlinePayments::class)->isSimulated(),
            'rules' => app(SellerBookingRuleRepositoryContract::class)->forSeller((int) $service->seller_id),
        ])->title('Review your booking');
    }

    /** A quotation price is not known yet, so it cannot be paid in advance. */
    private function canPayOnline(Item $service): bool
    {
        return ! $service->isQuotationOnly() && app(OnlinePayments::class)->available();
    }
}
