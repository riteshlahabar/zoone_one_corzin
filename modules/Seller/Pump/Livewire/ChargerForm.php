<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpChargerAction;
use App\Enums\PumpChargerType;
use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\PumpCharger;
use App\Pump\PumpChargerRules;
use App\Pump\PumpInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/** One EV charger of the pump. */
#[Layout('cuba.layouts.master')]
final class ChargerForm extends ResourceForm
{
    use Concerns\EditsPumpDetail;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Charger;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.chargers';
    }

    /** @param  ?PumpCharger  $row */
    protected function valuesOf(?Model $row): array
    {
        return $row === null ? ['availability' => '1'] : [
            'type' => $row->type->value,
            'power_kw' => $row->power(),
            'connector' => $row->connector,
            'typical_use' => (string) $row->typical_use,
            'availability' => (string) (int) $row->is_available,
        ];
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->title())
            ->subtitle('Add as many chargers as the pump has, one at a time.')
            ->fields([
                Field::select('type', 'Type', PumpChargerType::options())->required()->width(4)->placeholder('Choose…'),
                Field::number('power_kw', 'Power')->required()->width(4)->suffix('kW')->step('0.1')->placeholder('7.4'),
                Field::text('connector', 'Connector')->required()->width(4)->placeholder('Type 2, CCS2'),
                Field::text('typical_use', 'Typical use')->width(8),
                Field::select('availability', 'Availability', PumpInput::AVAILABILITY)->required()->width(4),
            ])
            ->submitLabel($this->rowId === null ? 'Add EV charger' : 'Save changes')
            ->cancelRoute($this->listRoute());
    }

    protected function rules(): array
    {
        return PumpChargerRules::rules('form.');
    }

    protected function validationMessages(): array
    {
        return PumpChargerRules::messages('form.');
    }

    protected function persist(): ?string
    {
        try {
            return $this->saved(app(SavePumpChargerAction::class)->handle($this->owner(), PumpChargerRules::data($this->form), $this->rowId));
        } catch (PumpRefusedException $e) {
            return $this->refused($e);
        }
    }

    public function render(): View
    {
        return $this->titled('EV chargers');
    }
}
