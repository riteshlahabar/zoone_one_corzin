<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreTimingsData;
use App\Actions\Seller\UpdateStoreTimingsAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use App\Support\Money;
use Modules\Seller\Shell\CurrentStore;

/**
 * Trading hours and the order floor.
 *
 * Times are IST wall-clock. An overnight window (opens 18:00, closes 02:00)
 * is legitimate, so the two times are only required to differ — `closes_at`
 * is never required to be later than `opens_at`.
 */
final class StoreTimingsForm extends StoreSettingsForm
{
    protected function routeName(): string
    {
        return 'seller.store.timings';
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Store timings')
            ->subtitle('All times are IST. Within this window your store still has to be switched on to take orders.')
            ->section('Trading window', [
                Field::time('opens_at', 'Opens at')->required()->width(4),
                Field::time('closes_at', 'Closes at')->required()->width(4)
                    ->hint('May be earlier than the opening time for an overnight store.'),
            ])
            ->section('Order floor', [
                Field::money('min_order_rupees', 'Minimum order')->width(4)
                    ->hint($this->floorHint()),
            ])
            ->submitLabel('Save timings')
            ->cancelRoute('seller.dashboard');
    }

    protected function valuesFrom(Seller $store): array
    {
        return [
            // The column is a `time`; an <input type="time"> wants HH:MM.
            'opens_at' => $this->forInput($store->opens_at),
            'closes_at' => $this->forInput($store->closes_at),
            // Blank, not 0.00, so leaving it empty keeps inheriting the floor.
            'min_order_rupees' => $store->min_order_paise === null
                ? ''
                : Money::fromPaise((int) $store->min_order_paise)->toRupees(),
        ];
    }

    protected function rules(): array
    {
        return [
            'form.opens_at' => ['required', 'date_format:H:i'],
            'form.closes_at' => ['required', 'date_format:H:i', 'different:form.opens_at'],
            'form.min_order_rupees' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.opens_at.required' => 'Please set the time your store opens.',
            'form.opens_at.date_format' => 'Enter the opening time as HH:MM, for example 09:00.',
            'form.closes_at.required' => 'Please set the time your store closes.',
            'form.closes_at.date_format' => 'Enter the closing time as HH:MM, for example 21:00.',
            'form.closes_at.different' => 'The closing time cannot be the same as the opening time.',
            'form.min_order_rupees.numeric' => 'The minimum order must be an amount in rupees, like 149.50.',
            'form.min_order_rupees.min' => 'The minimum order cannot be negative.',
        ];
    }

    /**
     * The HH:mm the time input posts is widened to HH:mm:ss by
     * StoreTimingsData itself, so this screen hands it over untouched rather
     * than keeping a second copy of that rule.
     */
    protected function save(Seller $store): void
    {
        app(UpdateStoreTimingsAction::class)->handle($store, StoreTimingsData::fromArray($this->form));
    }

    /** What the vertical charges when this store sets no floor of its own. */
    private function floorHint(): string
    {
        $vertical = app(CurrentStore::class)->withVertical()?->superCategory;
        $inherited = Money::fromPaise((int) ($vertical->min_order_paise ?? 0))->format();

        return "Leave blank to use your category's floor of {$inherited}. Stored as integer paise.";
    }

    /** HH:MM:SS from the column, HH:MM for the input. */
    private function forInput(mixed $value): string
    {
        return mb_substr((string) $value, 0, 5);
    }
}
