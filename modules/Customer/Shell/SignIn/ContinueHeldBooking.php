<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\SignIn;

use App\Booking\DayTimes;
use App\Booking\SlotCalendar;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Modules\Customer\Service\Support\BookingDraft;
use Throwable;

/**
 * After sign-in, puts the guest's held service choices back into the booking
 * draft and opens the first booking step; held table choices go to
 * ContinueHeldTable. Nothing is booked or paid here: the customer still goes
 * through the steps and presses confirm, and PlaceBookingAction checks
 * everything once more.
 */
final class ContinueHeldBooking
{
    public const KEPT = 'Welcome back, your booking choices are kept.';

    public function __construct(
        private readonly Session $session,
        private readonly PendingBooking $bookings,
        private readonly ServiceRepositoryContract $services,
        private readonly SlotCalendar $calendar,
        private readonly BookingDraft $draft,
        private readonly ContinueHeldTable $table,
    ) {}

    /** The page to open, or null when no booking was waiting. */
    public function url(): ?string
    {
        $held = $this->bookings->take();

        if ($held === null) {
            return null;
        }

        if (isset($held['table'])) {
            return $this->table->url($held);
        }

        $service = $this->services->findPublicService($held['service']);

        if ($service === null) {
            // Its own page is a 404 now.
            return $this->tell('That service is no longer available. Please choose another.', route('customer.services'));
        }

        $servicePage = route('customer.services.show', ['id' => $service->id]);
        $package = $service->packages->firstWhere('id', $held['package']);
        $startsAt = $this->startsAt($held['starts_at']);

        if ($held['expired']) {
            return $this->tell("Signing in took a while, so your choices for {$service->name} were not kept. Please choose again.", $servicePage);
        }

        if ($package === null || $startsAt === null) {
            return $this->tell("Please choose a package and time for {$service->name} again.", $servicePage);
        }

        // A taken time is kept too: the time step opens on that date and asks for another slot.
        $this->draft->merge($service->id, ['package_id' => (int) $package->id, 'starts_at' => $startsAt->toIso8601String()]);
        $sellerId = (int) $service->seller_id;
        $minutes = (int) $package->duration_max_minutes;
        $notFree = $this->calendar->isFree($sellerId, $startsAt, $minutes)
            ? null
            : $this->calendar->breakInTheWay($sellerId, $startsAt, $minutes) ?? DayTimes::TAKEN;

        $this->session->flash(ContinueAfterSignIn::NOTICE, [
            'message' => $notFree === null ? self::KEPT : self::KEPT.' '.$notFree,
            'failed' => $notFree !== null,
            'option' => null,
        ]);

        return route('customer.book', ['id' => $service->id]);
    }

    private function startsAt(string $value): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function tell(string $message, string $url): string
    {
        $this->session->flash(ContinueAfterSignIn::NOTICE, ['message' => $message, 'failed' => true, 'option' => null]);

        return $url;
    }
}
