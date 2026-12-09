<?php

declare(strict_types=1);

namespace Modules\Admin\Pincode\Livewire;

use App\Actions\Pincode\SavePincodeAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\PincodeRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/** Add a pincode to the map, or correct one. The pincode itself is fixed once saved. */
#[Layout('cuba.layouts.master')]
class PincodeForm extends ResourceForm
{
    #[Locked]
    public ?string $editing = null;

    public function mount(?string $pincode = null): void
    {
        $this->form = $this->blankForm();

        if ($pincode === null) {
            return;
        }

        $row = app(PincodeRepositoryContract::class)->centroid($pincode);
        abort_if($row === null, 404);

        $this->editing = $row->pincode;
        $this->fillForm([
            'pincode' => $row->pincode,
            'lat' => (string) $row->lat,
            'lng' => (string) $row->lng,
            'city' => $row->city,
            'state' => $row->state,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->editing ? "Edit pincode {$this->editing}" : 'Add pincode')
            ->subtitle('Find the latitude and longitude on Google Maps: right-click the area and copy the two numbers.')
            ->section('Pincode', [
                Field::text('pincode', 'Pincode')->required()->width(4)->placeholder('411001'),
                Field::text('city', 'City / district')->required()->width(4)->placeholder('Pune'),
                Field::text('state', 'State')->required()->width(4)->placeholder('Maharashtra'),
                Field::text('lat', 'Latitude')->required()->width(6)->placeholder('18.5204'),
                Field::text('lng', 'Longitude')->required()->width(6)->placeholder('73.8567'),
            ], null, 'fa-solid fa-location-dot')
            ->submitLabel($this->editing ? 'Save changes' : 'Add pincode')
            ->cancelRoute('admin.pincode.index');
    }

    protected function rules(): array
    {
        $rules = PincodeRules::rules('form.');
        $rules['form.pincode'][] = $this->editing
            ? Rule::in([$this->editing])
            : Rule::unique('pincodes', 'pincode');

        return $rules;
    }

    protected function validationMessages(): array
    {
        return PincodeRules::messages('form.') + [
            'form.pincode.unique' => 'This pincode is already on the map. Edit it from the list.',
            'form.pincode.in' => 'The pincode cannot be changed. Add a new one instead.',
        ];
    }

    protected function persist(): ?string
    {
        $row = app(SavePincodeAction::class)->handle(
            (string) $this->form['pincode'],
            (float) $this->form['lat'],
            (float) $this->form['lng'],
            (string) $this->form['city'],
            (string) $this->form['state'],
        );
        session()->flash('success', "Pincode {$row->pincode} ({$row->city}) saved. Stores can now register there.");

        return route('admin.pincode.index');
    }
}
