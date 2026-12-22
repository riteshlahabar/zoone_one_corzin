<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\AddStoreHolidayAction;
use App\Actions\Seller\RemoveStoreHolidayAction;
use App\Models\Seller;
use App\Repositories\Contracts\SellerHolidayRepositoryContract;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreWords;

/**
 * The holidays card under the timings form: dates the store is shut all day.
 *
 * Nested, not full-page, so it saves each date on its own without touching
 * the weekly hours above it. The store comes from CurrentStore on every
 * call, and removal matches the id together with that store, so another
 * store's holiday id removes nothing.
 */
final class StoreHolidays extends Component
{
    use StaysOnItsStore;

    /** Upcoming holidays one store may hold; past dates drop off by themselves. */
    public const MAX_UPCOMING = 60;

    /** Y-m-d from the date input (the one ISO exception, IstDate::INPUT_DATE). */
    public string $closedOn = '';

    public string $note = '';

    public ?string $flash = null;

    public function render(): View
    {
        return view('seller-store::holidays', [
            'holidays' => app(SellerHolidayRepositoryContract::class)->upcomingForSeller((int) $this->store()->id),
            'orders' => StoreWords::for($this->store())->orders,
        ]);
    }

    public function add(): void
    {
        $store = $this->store();
        $today = IstDate::today()->format('Y-m-d');

        $validator = validator(
            ['closedOn' => $this->closedOn, 'note' => $this->note],
            [
                'closedOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
                'note' => ['nullable', 'string', 'max:100'],
            ],
            [
                'closedOn.required' => 'Pick the date your store will be closed.',
                'closedOn.date_format' => 'Pick a valid date from the calendar.',
                'closedOn.after_or_equal' => 'A holiday must be today or later.',
                'note.max' => 'Keep the note under 100 characters.',
            ],
        );

        $validator->after(function ($v) use ($store): void {
            if (app(SellerHolidayRepositoryContract::class)->upcomingForSeller((int) $store->id)->count() >= self::MAX_UPCOMING) {
                $v->errors()->add('closedOn', 'You can list up to '.self::MAX_UPCOMING.' upcoming holidays. Remove one first.');
            }
        });

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $field = $validator->errors()->has('closedOn') ? 'holiday-date' : 'holiday-note';
            $this->dispatch('crud-focus-invalid', field: $field);

            return;
        }

        $holiday = app(AddStoreHolidayAction::class)->handle(
            $store,
            IstDate::parseDate($this->closedOn) ?? IstDate::today(),
            $this->note,
        );

        $this->flash = 'Closed on '.IstDate::date($holiday->closed_on).' saved.';
        $this->reset('closedOn', 'note');
        $this->resetValidation();
    }

    public function remove(int $id): void
    {
        if (app(RemoveStoreHolidayAction::class)->handle($this->store(), $id)) {
            $this->flash = 'Holiday removed.';
        }
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }
}
