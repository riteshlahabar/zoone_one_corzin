<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire;

use App\Actions\Pump\SavePumpFacilityAction;
use App\Enums\PumpDetail;
use App\Enums\PumpFacilityStatus;
use App\Enums\PumpFacilityType;
use App\Exceptions\PumpRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\PumpFacility;
use App\Pump\PumpFacilityRules;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;

/** One facility of the pump and whether it can be used now. */
#[Layout('cuba.layouts.master')]
final class FacilityForm extends ResourceForm
{
    use Concerns\EditsPumpDetail;

    protected function detail(): PumpDetail
    {
        return PumpDetail::Facility;
    }

    protected function listRoute(): string
    {
        return 'seller.pump.facilities';
    }

    /** @param  ?PumpFacility  $row */
    protected function valuesOf(?Model $row): array
    {
        return $row === null
            ? ['availability' => PumpFacilityStatus::Available->value]
            : ['facility' => $row->facility->value, 'availability' => $row->status->value];
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->title())
            ->subtitle('Each facility is listed once.')
            ->fields([
                Field::select('facility', 'Facility', PumpFacilityType::options())->required()->placeholder('Choose…'),
                Field::select('availability', 'Availability', PumpFacilityStatus::options())->required(),
            ])
            ->submitLabel($this->rowId === null ? 'Add facility' : 'Save changes')
            ->cancelRoute($this->listRoute());
    }

    protected function rules(): array
    {
        return PumpFacilityRules::rules('form.');
    }

    protected function validationMessages(): array
    {
        return PumpFacilityRules::messages('form.');
    }

    protected function persist(): ?string
    {
        try {
            return $this->saved(app(SavePumpFacilityAction::class)->handle($this->owner(), PumpFacilityRules::data($this->form), $this->rowId));
        } catch (PumpRefusedException $e) {
            return $this->refused($e);
        }
    }

    public function render(): View
    {
        return $this->titled('Facilities');
    }
}
