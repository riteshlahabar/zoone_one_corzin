<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpFuelAction;
use App\Enums\PumpDetail;
use App\Enums\PumpFuelType;
use App\Exceptions\PumpRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\PumpFuel;
use App\Pump\PumpFuelRules;
use App\Pump\PumpInput;
use App\Support\IstDate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/** The price of one fuel. The time of the last price update is kept by SavePumpFuelAction. */
#[Layout('cuba.layouts.master')]
final class FuelForm extends ResourceForm
{
    use Concerns\EditsPumpDetail;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Fuel;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.fuels';
    }

    /** @param  ?PumpFuel  $row */
    protected function valuesOf(?Model $row): array
    {
        return $row === null ? ['availability' => '1'] : [
            'fuel' => $row->fuel->value,
            'price' => $row->price()->toRupees(),
            'availability' => (string) (int) $row->is_available,
        ];
    }

    protected function formConfig(): FormConfig
    {
        $fuel = $this->row();

        return FormConfig::make($this->title())
            ->subtitle($fuel === null
                ? 'One price for each fuel. The time of the price is saved by itself.'
                : 'Last price update: '.IstDate::dateTime($fuel->priced_at).'. It changes by itself when you change the price.')
            ->fields([
                Field::select('fuel', 'Fuel', PumpFuelType::options())->required()->width(4)->placeholder('Choose…'),
                Field::money('price', 'Price')->required()->width(4)->hint('For one litre; for CNG, one kilogram.'),
                Field::select('availability', 'Availability', PumpInput::AVAILABILITY)->required()->width(4),
            ])
            ->submitLabel($fuel === null ? 'Add fuel price' : 'Save changes')
            ->cancelRoute($this->listRoute());
    }

    protected function rules(): array
    {
        return PumpFuelRules::rules('form.');
    }

    protected function validationMessages(): array
    {
        return PumpFuelRules::messages('form.');
    }

    protected function persist(): ?string
    {
        try {
            return $this->saved(app(SavePumpFuelAction::class)->handle($this->owner(), PumpFuelRules::data($this->form), $this->rowId));
        } catch (PumpRefusedException $e) {
            return $this->refused($e);
        }
    }

    public function render(): View
    {
        return $this->titled('Fuel prices');
    }
}
