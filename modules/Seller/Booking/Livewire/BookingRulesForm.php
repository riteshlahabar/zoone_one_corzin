<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Livewire;

use App\Actions\Booking\SaveBookingRulesAction;
use App\Booking\BookingRules;
use App\Exceptions\BookingBlockedException;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;

/**
 * `/seller/bookings/rules` — the store's cancel / reschedule rules. No {id}:
 * the store is CurrentStore, so one seller can never read or save another's.
 */
#[Layout('cuba.layouts.master')]
final class BookingRulesForm extends Component
{
    use StaysOnItsStore;

    public int|string $cancelCutoffHours = 2;

    public int|string $rescheduleCutoffHours = 2;

    public int|string $maxReschedules = 2;

    public bool $providerCanCancel = true;

    public function mount(SellerBookingRuleRepositoryContract $rules): void
    {
        $saved = $rules->forSeller($this->sellerId());
        $this->cancelCutoffHours = $saved->cancelCutoffHours;
        $this->rescheduleCutoffHours = $saved->rescheduleCutoffHours;
        $this->maxReschedules = $saved->maxReschedules;
        $this->providerCanCancel = $saved->providerCanCancel;
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'cancelCutoffHours' => ['required', 'integer', Rule::in(BookingRules::CUTOFF_OPTIONS)],
            'rescheduleCutoffHours' => ['required', 'integer', Rule::in(BookingRules::CUTOFF_OPTIONS)],
            'maxReschedules' => ['required', 'integer', 'between:0,'.BookingRules::MAX_RESCHEDULES_LIMIT],
            'providerCanCancel' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'cancelCutoffHours.required' => 'Choose a cancellation cutoff.',
            'cancelCutoffHours.*' => 'Choose one of the listed cancellation cutoffs.',
            'rescheduleCutoffHours.required' => 'Choose a reschedule cutoff.',
            'rescheduleCutoffHours.*' => 'Choose one of the listed reschedule cutoffs.',
            'maxReschedules.required' => 'Choose how many reschedules a booking may have.',
            'maxReschedules.*' => 'Choose between 0 and '.BookingRules::MAX_RESCHEDULES_LIMIT.' reschedules.',
            'providerCanCancel.boolean' => 'Turn provider cancellation on or off.',
        ];
    }

    public function save(SaveBookingRulesAction $save): void
    {
        $this->resetValidation();

        try {
            $data = $this->validate();
            $save->handle($this->sellerId(), new BookingRules(
                (int) $data['cancelCutoffHours'],
                (int) $data['rescheduleCutoffHours'],
                (int) $data['maxReschedules'],
                (bool) $data['providerCanCancel'],
            ));
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: array_key_first($e->validator->errors()->messages()));

            return;
        } catch (BookingBlockedException $e) {
            $this->addError($e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $e->field);

            return;
        }

        session()->now('success', 'Booking rules saved. They apply to every booking, including existing ones.');
    }

    public function render(): View
    {
        return view('seller-booking::rules', [
            'cutoffs' => BookingRules::CUTOFF_OPTIONS,
            'maxLimit' => BookingRules::MAX_RESCHEDULES_LIMIT,
        ])->layoutData([
            'pageTitle' => 'Booking rules',
            'breadcrumbs' => [['label' => 'Bookings', 'route' => 'seller.booking.index'], ['label' => 'Booking rules']],
        ]);
    }

    private function sellerId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
