<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire;

use App\Booking\DayTimes;
use App\Booking\SlotCalendar;
use App\Enums\BookingDayState;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Customer\Service\Support\BookingDraft;

/**
 * `/book/{id}/time` — step 3: a month calendar of the dates the provider
 * has slots on and the free times of the chosen day. A date whose slots are
 * all taken for the length of the chosen services says Full and cannot be
 * picked.
 */
#[Layout('customer::layouts.app')]
final class BookingSlot extends Component
{
    use Concerns\OffersFreeSlots;
    use Concerns\ReadsChosenServices;
    use Concerns\ReportsBookingErrors;
    use Concerns\ResolvesPublicService;

    public int $serviceId;

    public string $month = '';

    public string $date = '';

    public string $time = '';

    public string $scheduleNote = '';

    public function mount(int $id, BookingDraft $draft): mixed
    {
        $this->serviceId = $id;
        $this->service();

        if (! $draft->hasDetails($id)) {
            return $this->redirectRoute('customer.book', ['id' => $id], navigate: true);
        }

        $chosen = $draft->startsAt($id)?->setTimezone(IstDate::TIMEZONE);
        $this->date = $chosen?->format('Y-m-d') ?? '';
        $this->time = $chosen?->format('H:i') ?? '';
        $this->month = ($chosen ?? IstDate::today())->format('Y-m');
        $this->scheduleNote = (string) ($draft->get($id)['schedule_note'] ?? '');

        return null;
    }

    public function shiftMonth(int $by): void
    {
        $first = IstDate::today()->startOfMonth();
        $last = IstDate::today()->addDays(SlotCalendar::HORIZON_DAYS)->startOfMonth();
        $next = $this->monthStart()->addMonths($by > 0 ? 1 : -1);

        if ($next->betweenIncluded($first, $last)) {
            $this->month = $next->format('Y-m');
        }
    }

    public function pickDate(string $date, SlotCalendar $calendar): void
    {
        $day = $this->parseDay($date);

        if ($day === null) {
            return;
        }

        $this->resetErrorBag();
        $service = $this->service();
        $duration = $this->bundle()->maxMinutes();
        $state = $calendar->dayStates((int) $service->seller_id, $day, $day, $duration)[$day->format('Y-m-d')];

        if (! $state->canBePicked()) {
            $this->addError('date', DayTimes::NONE_FREE);
            $this->dispatch('crud-focus-invalid', field: 'date');

            return;
        }

        $this->date = $day->format('Y-m-d');
        $this->time = '';
    }

    public function pickTime(string $time): void
    {
        $this->time = preg_match('/^\d{2}:\d{2}$/', $time) === 1 ? $time : '';
        $this->resetErrorBag('time');
    }

    public function continue(SlotCalendar $calendar, BookingDraft $draft): mixed
    {
        $service = $this->service();
        $day = $this->parseDay($this->date);

        if (! $service->packages->contains('id', $draft->packageId($service->id))) {
            return $this->redirectRoute('customer.book', ['id' => $service->id], navigate: true);
        }

        if ($this->reportGoneServices()) {
            $this->dispatch('crud-focus-invalid', field: 'moreServices');

            return null;
        }

        if ($day === null) {
            $this->addError('date', 'Choose a date.');
            $this->dispatch('crud-focus-invalid', field: 'date');

            return null;
        }

        $startsAt = $this->time === '' ? null : CarbonImmutable::createFromFormat('Y-m-d H:i', $this->date.' '.$this->time, IstDate::TIMEZONE);

        if ($startsAt === null || ! $calendar->isFree((int) $service->seller_id, $startsAt, $this->bundle()->maxMinutes())) {
            $this->addError('time', $startsAt === null ? 'Choose a time slot.' : $this->notFreeMessage((int) $service->seller_id, $startsAt, $this->bundle()->maxMinutes(), $this->takenMessage()));
            $this->dispatch('crud-focus-invalid', field: 'time');

            return null;
        }

        $note = mb_substr(trim($this->scheduleNote), 0, 300);
        $draft->merge($service->id, ['starts_at' => $startsAt->toIso8601String(), 'schedule_note' => $note === '' ? null : $note]);

        return $this->redirectRoute('customer.book.review', ['id' => $service->id], navigate: true);
    }

    public function render(SlotCalendar $calendar, BookingDraft $draft, ReviewRepositoryContract $reviews, AddressRepositoryContract $addresses): View
    {
        $service = $this->service();
        $bundle = $this->bundle();
        $duration = $bundle->maxMinutes();
        $day = $this->parseDay($this->date);
        $addressId = $draft->get($service->id)['address_id'] ?? null;
        $this->reportGoneServices();

        return view('customer::service.booking-slot', [
            'service' => $service,
            'package' => $bundle->first()->package,
            'bundle' => $bundle,
            'monthStart' => $this->monthStart(),
            'days' => $this->days($calendar, (int) $service->seller_id, $duration),
            ...$this->freeSlots((int) $service->seller_id, $day, $duration, $this->takenMessage()),
            'chosenDay' => $day,
            'rating' => $reviews->ratingForSeller((int) $service->seller_id),
            'address' => $addressId === null ? null : $addresses->findForCustomer((int) $addressId, (int) Auth::id()),
        ])->title('Pick a time · '.$service->name);
    }

    private function takenMessage(): string
    {
        return $this->bundle()->hasSeveral() ? DayTimes::TOO_SHORT_FOR_ALL : DayTimes::TAKEN;
    }

    /** @return list<?array{date: string, day: int, state: BookingDayState}> null pads the first week */
    private function days(SlotCalendar $calendar, int $sellerId, int $durationMaxMinutes): array
    {
        $start = $this->monthStart();
        $states = $calendar->dayStates($sellerId, $start, $start->endOfMonth()->startOfDay(), $durationMaxMinutes);
        $cells = array_fill(0, $start->isoWeekday() - 1, null);

        for ($d = $start; $d->month === $start->month; $d = $d->addDay()) {
            $cells[] = [
                'date' => $d->format('Y-m-d'),
                'day' => $d->day,
                'state' => $states[$d->format('Y-m-d')],
            ];
        }

        return $cells;
    }

    private function monthStart(): CarbonImmutable
    {
        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) === 1 ? $this->month : IstDate::today()->format('Y-m');

        return CarbonImmutable::createFromFormat('Y-m-d', $month.'-01', IstDate::TIMEZONE)->startOfDay();
    }

    private function parseDay(string $date): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $date, IstDate::TIMEZONE)?->startOfDay();
    }
}
