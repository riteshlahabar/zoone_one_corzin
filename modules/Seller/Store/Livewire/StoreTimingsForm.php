<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\Data\StoreTimingsData;
use App\Actions\Seller\UpdateStoreTimingsAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Models\Seller;
use App\Support\DeliveryText;
use App\Support\Money;
use App\Support\TradingHours;
use Modules\Seller\Shell\Concerns\UsesStoreWords;

/**
 * Weekly trading hours and the order floor. Holidays are the card below the
 * form (StoreHolidays), because each one saves on its own.
 *
 * Times are IST wall-clock. An overnight window (opens 18:00, closes 02:00)
 * is legitimate, so on an open day the two times are only required to
 * differ. A closed day keeps its times, so re-opening it restores them.
 *
 * A service store has no order floor (a booking has no minimum), so it is
 * not asked one and keeps the value it has.
 */
final class StoreTimingsForm extends StoreSettingsForm
{
    use UsesStoreWords;

    protected function routeName(): string
    {
        return 'seller.store.timings';
    }

    protected function formConfig(): FormConfig
    {
        $fields = [];

        foreach (StoreTimingsData::PREFIXES as $weekday => $prefix) {
            $day = TradingHours::DAY_NAMES[$weekday];
            $fields[] = Field::time("{$prefix}_opens", "{$day} opens")->required()->width(5);
            $fields[] = Field::time("{$prefix}_closes", "{$day} closes")->required()->width(5);
            $fields[] = Field::checkbox("{$prefix}_closed", 'Closed')->width(2);
        }

        $config = FormConfig::make('Store timings')
            ->subtitle('All times are IST. Within these hours your store still has to be switched on to take '.$this->words()->orders.'.')
            ->section('Weekly hours', $fields, 'A closing time earlier than the opening time runs past midnight.');

        if ($this->hasOrderFloor()) {
            $config->section('Order floor', [
                Field::money('min_order_rupees', 'Minimum order')->width(4)
                    ->hint($this->floorHint()),
            ]);
        }

        return $config->submitLabel('Save timings')
            ->cancelRoute('seller.dashboard')
            ->after('seller-store::holidays-panel');
    }

    protected function valuesFrom(Seller $store): array
    {
        $values = [];
        $days = $store->weeklyHours->keyBy('weekday');

        foreach (StoreTimingsData::PREFIXES as $weekday => $prefix) {
            $day = $days->get($weekday);
            $values["{$prefix}_opens"] = $this->forInput($day->opens_at ?? TradingHours::DEFAULT_OPENS);
            $values["{$prefix}_closes"] = $this->forInput($day->closes_at ?? TradingHours::DEFAULT_CLOSES);
            $values["{$prefix}_closed"] = (bool) ($day->is_closed ?? false);
        }

        // Blank, not 0.00, so leaving it empty keeps inheriting the floor.
        $values['min_order_rupees'] = $store->min_order_paise === null
            ? ''
            : Money::fromPaise((int) $store->min_order_paise)->toRupees();

        return $values;
    }

    protected function rules(): array
    {
        $rules = [];

        foreach (StoreTimingsData::PREFIXES as $prefix) {
            $rules["form.{$prefix}_opens"] = ['required', 'date_format:H:i'];
            $rules["form.{$prefix}_closes"] = ['required', 'date_format:H:i', "different:form.{$prefix}_opens"];
            $rules["form.{$prefix}_closed"] = ['boolean'];
        }

        $rules['form.min_order_rupees'] = $this->hasOrderFloor() ? ['nullable', 'numeric', 'min:0', 'max:999999'] : ['exclude'];

        return $rules;
    }

    protected function validationMessages(): array
    {
        $messages = [];

        foreach (StoreTimingsData::PREFIXES as $weekday => $prefix) {
            $day = TradingHours::DAY_NAMES[$weekday];
            $messages["form.{$prefix}_opens.required"] = "Please set the time your store opens on {$day}.";
            $messages["form.{$prefix}_opens.date_format"] = "Enter {$day}'s opening time as HH:MM, for example 09:00.";
            $messages["form.{$prefix}_closes.required"] = "Please set the time your store closes on {$day}.";
            $messages["form.{$prefix}_closes.date_format"] = "Enter {$day}'s closing time as HH:MM, for example 21:00.";
            $messages["form.{$prefix}_closes.different"] = "{$day}'s closing time cannot be the same as its opening time.";
        }

        return $messages + [
            'form.min_order_rupees.numeric' => 'The minimum order must be an amount in rupees, like 149.50.',
            'form.min_order_rupees.min' => 'The minimum order cannot be negative.',
        ];
    }

    /** StoreTimingsData widens HH:mm to HH:mm:ss itself; one copy of that rule. */
    protected function save(Seller $store): void
    {
        $form = $this->hasOrderFloor() ? $this->form : [...$this->form, 'min_order_rupees' => $this->valuesFrom($store)['min_order_rupees']];

        app(UpdateStoreTimingsAction::class)->handle($store, StoreTimingsData::fromArray($form));
    }

    /** Only a basket has a minimum; a booking does not. */
    private function hasOrderFloor(): bool
    {
        return DeliveryText::appliesTo($this->store());
    }

    /** No store-level minimum means no minimum order. */
    private function floorHint(): string
    {
        return 'Leave blank for no minimum order.';
    }

    /** HH:MM:SS from the column, HH:MM for the input. */
    private function forInput(mixed $value): string
    {
        return mb_substr((string) $value, 0, 5);
    }
}
