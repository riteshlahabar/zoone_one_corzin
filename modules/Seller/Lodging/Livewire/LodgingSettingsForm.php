<?php

declare(strict_types=1);

namespace Modules\Seller\Lodging\Livewire;

use App\Actions\Lodging\Data\LodgingSettingsData;
use App\Actions\Lodging\SaveLodgingSettingsAction;
use App\Exceptions\LodgingRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Lodging\LodgingDoor;
use App\Lodging\LodgingSettings;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/**
 * Lodging → Settings: check-in time, check-out time and until when a customer
 * may cancel, with what is still missing before the lodge can take bookings.
 * No {id}: the store is always the open one.
 */
#[Layout('cuba.layouts.master')]
final class LodgingSettingsForm extends ResourceForm
{
    use Concerns\OpensLodgingStore;
    use StaysOnItsStore;

    public function mount(LodgingSettingRepositoryContract $settings): void
    {
        $saved = $settings->forSeller($this->storeId());
        $this->form = $this->blankForm();

        if ($saved !== null) {
            $this->fillForm([
                'check_in_time' => $saved->checkInTime,
                'check_out_time' => $saved->checkOutTime,
                'cancel_window_hours' => (string) $saved->cancelWindowHours,
            ]);
        }
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Lodging settings')
            ->subtitle('All times are IST. Bookings already made keep the times and cancel rule they were made with.')
            ->fields([
                Field::time('check_in_time', 'Check-in time')->required()->width(4)
                    ->hint('Guests can come from this time.'),
                Field::time('check_out_time', 'Check-out time')->required()->width(4)
                    ->hint('Guests leave by this time.'),
                Field::number('cancel_window_hours', 'Customer can cancel until')->required()->width(4)
                    ->placeholder('24')->suffix('hours before check-in')
                    ->hint('24 = until one day before check-in. 0 = until check-in time.'),
            ])
            ->submitLabel('Save settings');
    }

    protected function rules(): array
    {
        return [
            'form.check_in_time' => ['bail', 'required', 'date_format:H:i'],
            'form.check_out_time' => ['bail', 'required', 'date_format:H:i'],
            'form.cancel_window_hours' => ['bail', 'required', 'integer', 'between:0,'.LodgingSettings::MAX_CANCEL_WINDOW_HOURS],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.check_in_time.required' => 'Enter the check-in time, such as 12:00 PM.',
            'form.check_in_time.date_format' => 'Enter the check-in time, such as 12:00 PM.',
            'form.check_out_time.required' => 'Enter the check-out time, such as 11:00 AM.',
            'form.check_out_time.date_format' => 'Enter the check-out time, such as 11:00 AM.',
            'form.cancel_window_hours.required' => 'Enter the hours, such as 24. Enter 0 to allow it until check-in time.',
            'form.cancel_window_hours.integer' => 'Enter whole hours, such as 24.',
            'form.cancel_window_hours.between' => 'Enter 0 to '.LodgingSettings::MAX_CANCEL_WINDOW_HOURS.' hours.',
        ];
    }

    protected function persist(): ?string
    {
        try {
            app(SaveLodgingSettingsAction::class)->handle($this->storeId(), new LodgingSettingsData(
                (string) $this->form['check_in_time'],
                (string) $this->form['check_out_time'],
                (int) $this->form['cancel_window_hours'],
            ));
        } catch (LodgingRefusedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', 'Lodging settings saved.');

        return route('seller.lodging.settings');
    }

    public function render(): View
    {
        return view('seller-lodging::settings', [
            'config' => $this->formConfig(),
            'missing' => app(LodgingDoor::class)->missing($this->storeId()),
        ])->layoutData([
            'pageTitle' => 'Lodging settings',
            'breadcrumbs' => [['label' => 'Lodging bookings', 'route' => 'seller.lodging.index'], ['label' => 'Settings']],
        ]);
    }
}
