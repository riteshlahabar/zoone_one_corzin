<?php

declare(strict_types=1);

namespace Modules\Seller\Pump\Livewire\Concerns;

use App\Enums\PumpDetail;
use App\Exceptions\PumpRefusedException;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Modules\Seller\Catalog\Livewire\Concerns\ReturnsToList;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/** Adds or edits one row of the open petrol pump; another store's id is a 404. */
trait EditsPumpDetail
{
    use OpensPumpStore, ReturnsToList, StaysOnItsStore;

    #[Locked]
    public ?int $rowId = null;

    abstract protected function detail(): PumpDetail;

    /** @return array<string, mixed> the form's values; of a new row when there is none */
    abstract protected function valuesOf(?Model $row): array;

    public function mount(?int $id = null): void
    {
        $this->storeId();
        $this->form = $this->blankForm();
        $this->rowId = $id;
        $this->fillForm($this->valuesOf($this->row()));
    }

    private function row(): ?Model
    {
        return $this->rowId === null
            ? null
            : app(PumpDetailRepositoryContract::class)->find($this->detail(), $this->owner(), $this->rowId) ?? abort(404);
    }

    private function saved(Model $row): string
    {
        session()->flash('success', "\"{$row->title()}\" was saved.");

        return $this->backToList();
    }

    /** The message at the field it is about. */
    private function refused(PumpRefusedException $e): null
    {
        $this->addError('form.'.$e->field, $e->getMessage());
        $this->focusFirstInvalid();

        return null;
    }

    private function title(): string
    {
        return ($this->rowId === null ? 'Add ' : 'Edit ').$this->detail()->noun();
    }

    private function titled(string $list): View
    {
        return parent::render()->layoutData(['pageTitle' => $this->title(), 'breadcrumbs' => [['label' => 'Petrol Pump'],
            ['label' => $list, 'route' => $this->listRoute()], ['label' => $this->title()]]]);
    }
}
