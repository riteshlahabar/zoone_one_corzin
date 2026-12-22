<?php

declare(strict_types=1);

namespace Modules\Seller\TableBooking\Livewire;

use App\Actions\TableBooking\Data\DiningTableData;
use App\Actions\TableBooking\SaveDiningTableAction;
use App\Enums\DiningArea;
use App\Exceptions\TableBookingRefusedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\DiningTable;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/** Adds or edits one table of the open store; another store's id is a 404. */
#[Layout('cuba.layouts.master')]
final class DiningTableForm extends ResourceForm
{
    use Concerns\OpensFoodStore;

    #[Locked]
    public ?int $tableId = null;

    public function mount(?int $id = null): void
    {
        $this->storeId();
        $this->form = $this->blankForm();
        $this->tableId = $id;
        $table = $this->table();

        $this->fillForm($table === null ? ['is_active' => true] : [
            'name' => $table->name,
            'seats' => (string) $table->seats,
            'area' => $table->area->value,
            'booking_charge_rupees' => $table->bookingCharge()->toRupees(),
            'is_active' => $table->is_active,
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->tableId ? 'Edit table' : 'Add table')
            ->subtitle('A party gets the smallest free table that seats it.')
            ->fields([
                Field::text('name', 'Name or number')->required()->placeholder('T1'),
                Field::number('seats', 'Seats')->required()->placeholder('4'),
                Field::select('area', 'Area', DiningArea::options())->required()->placeholder('Choose…'),
                Field::money('booking_charge_rupees', 'Booking charge (₹)')->required()
                    ->hint('What a customer pays online to book this table "table only", such as 100 for a table for 2. Enter 0 for free. Not charged when they order food with it.'),
                Field::checkbox('is_active', 'Active')
                    ->hint('When off, the table takes no new bookings. Bookings it already has stay.'),
            ])
            ->submitLabel($this->tableId ? 'Save changes' : 'Add table')
            ->cancelRoute('seller.table-booking.tables');
    }

    protected function rules(): array
    {
        return DiningTableRules::rules('form.') + ['form.is_active' => ['boolean']];
    }

    protected function validationMessages(): array
    {
        return DiningTableRules::messages('form.');
    }

    protected function persist(): ?string
    {
        try {
            $table = app(SaveDiningTableAction::class)->handle($this->storeId(), new DiningTableData(
                trim((string) $this->form['name']),
                (int) $this->form['seats'],
                DiningArea::from((string) $this->form['area']),
                (bool) $this->form['is_active'],
                DiningTableRules::chargePaise($this->form['booking_charge_rupees']),
            ), $this->table());
        } catch (TableBookingRefusedException $e) {
            $this->addError('form.'.$e->field, $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', "Table \"{$table->name}\" saved.");

        return route('seller.table-booking.tables');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->tableId ? 'Edit table' : 'Add table',
            'breadcrumbs' => [['label' => 'Table bookings', 'route' => 'seller.table-booking.index'],
                ['label' => 'Tables', 'route' => 'seller.table-booking.tables'], ['label' => $this->tableId ? 'Edit table' : 'Add table']],
        ]);
    }

    private function table(): ?DiningTable
    {
        return $this->tableId === null
            ? null
            : app(DiningTableRepositoryContract::class)->findForSeller($this->tableId, $this->storeId()) ?? abort(404);
    }
}
