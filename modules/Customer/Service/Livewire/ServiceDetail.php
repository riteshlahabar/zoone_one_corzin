<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Actions\Booking\SendEnquiryAction;
use App\Booking\SlotCalendar;
use App\Exceptions\BookingBlockedException;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\CustomerLocation;
use App\Support\IstDate;
use App\Support\Pincode;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Customer\Catalog\Livewire\Concerns\ShowsReviews;
use Modules\Customer\Service\Support\BookingDraft;
use Modules\Customer\Shell\SignIn\PendingBooking;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * `/services/{id}` — one provider's service: gallery, packages, a booking
 * card with live slots, reviews, the enquiry form, and similar services.
 *
 * Book Now stores the package and slot in the booking draft and moves to the
 * booking form; a guest's choices are held through sign-in instead
 * (PendingBooking). Nothing is booked from this page. The id is re-resolved on
 * every render through findPublicService(), so an unpublished service is a
 * 404 even mid-session.
 */
#[Layout('customer::layouts.app')]
final class ServiceDetail extends Component
{
    use Concerns\AddsServicesAtTheirShop;
    use Concerns\OffersFreeSlots;
    use Concerns\ReportsBookingErrors;
    use Concerns\ResolvesPublicService;
    use ShowsReviews;

    public int $serviceId;

    public ?int $packageId = null;

    public string $date = '';

    public string $time = '';

    public string $pincode = '';

    public ?bool $pincodeServed = null;

    public string $tab = 'packages';

    public bool $showEnquiry = false;

    public string $message = '';

    public bool $enquirySent = false;

    public function mount(int $id, CustomerLocation $location): void
    {
        $this->serviceId = $id;
        $service = $this->service();
        $this->packageId = (int) $service->packages->first()->id;
        $this->date = IstDate::today()->addDay()->format('Y-m-d');
        $this->pincode = (string) $location->pincode();

        if ($this->pincode !== '') {
            $this->checkPincode();
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'packageId' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'pincode' => ['nullable', Pincode::RULE],
            'message' => ['required', 'string', 'max:'.SendEnquiryAction::MAX_LENGTH],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'packageId.required' => 'Choose a package.',
            'date.required' => 'Choose a service date.',
            'date.date_format' => 'Choose a service date.',
            'time.required' => 'Choose an available time slot.',
            'time.date_format' => 'Choose an available time slot.',
            'pincode.regex' => 'Enter a valid 6-digit PIN code.',
            'message.required' => 'Write your question.',
            'message.max' => 'Keep your question under '.SendEnquiryAction::MAX_LENGTH.' characters.',
        ];
    }

    public function selectPackage(int $packageId): void
    {
        if ($this->service()->packages->contains('id', $packageId)) {
            $this->packageId = $packageId;
            $this->time = '';
            $this->resetErrorBag('time');
        }
    }

    public function selectSlot(string $time): void
    {
        $this->time = $time;
        $this->resetErrorBag('time');
    }

    public function updatedDate(): void
    {
        $this->time = '';
        $this->resetErrorBag('time');
        $this->validateFieldAndFocus('date');
    }

    public function updatedPincode(): void
    {
        $this->pincodeServed = null;

        if (strlen($this->pincode) === 6) {
            $this->checkPincode();
        }
    }

    public function checkPincode(): void
    {
        $this->validateFieldAndFocus('pincode');
        $this->pincodeServed = app(ServiceabilityChecker::class)->coversPincode($this->service()->seller, $this->pincode);
    }

    public function bookNow(SlotCalendar $calendar, BookingDraft $draft): mixed
    {
        $service = $this->service();
        $this->validateFieldAndFocus('date');
        $this->validateFieldAndFocus('time');
        $package = $service->packages->firstWhere('id', $this->packageId);

        if ($package === null) {
            $this->showBlocked(new BookingBlockedException('Choose a package.', 'packageId'));

            return null;
        }

        $startsAt = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$this->date} {$this->time}", IstDate::TIMEZONE);

        if (! $calendar->isFree((int) $service->seller_id, $startsAt, (int) $package->duration_max_minutes)) {
            $this->showBlocked(new BookingBlockedException($this->notFreeMessage((int) $service->seller_id, $startsAt, (int) $package->duration_max_minutes), 'time'));

            return null;
        }

        if (Auth::guest()) {
            // ContinueHeldBooking puts these back in the draft after sign-in.
            app(ReturnAfterSignIn::class)->remember(route('customer.book', ['id' => $service->id]));
            app(PendingBooking::class)->remember($service->id, (int) $package->id, $startsAt->toIso8601String());

            return $this->redirectRoute('customer.login', navigate: true);
        }

        $draft->merge($service->id, ['package_id' => (int) $package->id, 'starts_at' => $startsAt->toIso8601String()]);

        return $this->redirectRoute('customer.book', ['id' => $service->id], navigate: true);
    }

    public function toggleEnquiry(): mixed
    {
        if (! Auth::check()) {
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.services.show', ['id' => $this->serviceId]));

            return $this->redirectRoute('customer.login', navigate: true);
        }

        $this->showEnquiry = ! $this->showEnquiry;
        $this->enquirySent = false;

        return null;
    }

    public function sendEnquiry(SendEnquiryAction $send): void
    {
        abort_unless(Auth::check(), 403);
        $this->validateFieldAndFocus('message');

        try {
            $send->handle((int) Auth::id(), $this->serviceId, $this->message);
        } catch (BookingBlockedException $e) {
            $this->showBlocked($e);

            return;
        }

        $this->reset('message', 'showEnquiry');
        $this->enquirySent = true;
    }

    public function render(ServiceRepositoryContract $services): View
    {
        $service = $this->service();
        $package = $service->packages->firstWhere('id', $this->packageId) ?? $service->packages->first();
        $day = $this->validDate();
        $reviewData = $this->reviewData($service);

        return view('customer::service.detail', [
            'service' => $service,
            'package' => $package,
            ...$this->freeSlots((int) $service->seller_id, $day, (int) $package->duration_max_minutes),
            ...$reviewData,
            'rating' => $reviewData['storeRating'],
            'related' => $services->relatedServices($service),
            'minDate' => IstDate::today()->format('Y-m-d'),
            'maxDate' => IstDate::today()->addDays(SlotCalendar::HORIZON_DAYS)->format('Y-m-d'),
            'myEnquiry' => Auth::check() ? app(EnquiryRepositoryContract::class)->latestForCustomer((int) Auth::id(), $service->id) : null,
        ])->title($service->name);
    }

    private function validDate(): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $this->date, IstDate::TIMEZONE)?->startOfDay();
    }
}
