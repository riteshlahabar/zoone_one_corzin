<?php

declare(strict_types=1);

namespace Modules\Admin\Gst\Livewire;

use App\Actions\Gst\SaveGstRateAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Repositories\Contracts\GstRateRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

#[Layout('cuba.layouts.master')]
class GstRateForm extends ResourceForm
{
    #[Locked]
    public ?int $rateId = null;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->fillForm(['is_active' => true]);

            return;
        }

        $rate = app(GstRateRepositoryContract::class)->find($id) ?? abort(404);
        $this->rateId = $rate->id;
        $this->fillForm([
            'name' => $rate->name,
            'percent' => rtrim(rtrim(number_format($rate->rate_bps / 100, 2, '.', ''), '0'), '.'),
            'is_active' => (bool) $rate->is_active,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->rateId ? 'Edit GST rate' : 'New GST rate')
            ->subtitle('Prices stay GST-inclusive. Changing a rate affects new orders only.')
            ->section('Rate', [
                Field::text('name', 'Name')->required()->width(6)->placeholder('GST 18%'),
                Field::number('percent', 'Rate')->required()->width(3)->suffix('%')->step('0.01'),
                Field::checkbox('is_active', 'Active')->width(3)->hint('Sellers can pick it.'),
            ], null, 'fa-solid fa-percent')
            ->submitLabel($this->rateId ? 'Save changes' : 'Create rate')
            ->cancelRoute('admin.gst.index');
    }

    protected function rules(): array
    {
        $rules = GstRateRules::rules('form.');
        $rules['form.name'][] = Rule::unique('gst_rates', 'name')->ignore($this->rateId);
        $rules['form.is_active'] = ['boolean'];

        return $rules;
    }

    protected function validationMessages(): array
    {
        return GstRateRules::messages('form.') + ['form.name.unique' => 'A GST rate with this name already exists.'];
    }

    protected function persist(): ?string
    {
        $rate = $this->rateId === null ? null : app(GstRateRepositoryContract::class)->find($this->rateId);
        $saved = app(SaveGstRateAction::class)->handle(
            (string) $this->form['name'],
            (string) $this->form['percent'],
            (bool) ($this->form['is_active'] ?? false),
            $rate,
        );
        session()->flash('success', "\"{$saved->name}\" saved at {$saved->percent()}.");

        return route('admin.gst.index');
    }
}
