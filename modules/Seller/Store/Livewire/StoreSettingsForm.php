<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Livewire\Crud\ResourceForm;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;

/**
 * The spine of the three store-settings screens.
 *
 * Each one edits a different slice of the signed-in seller's own record, so
 * they differ only in the fields they declare, the values they read back and
 * the Action they hand the form to. Everything they share — resolving the
 * store, the page strip, flashing and returning to themselves — lives here.
 *
 * Validation, the red asterisk and focusing the first invalid field all come
 * from App\Livewire\Crud\ResourceForm and are not re-implemented.
 */
#[Layout('cuba.layouts.master')]
abstract class StoreSettingsForm extends ResourceForm
{
    use StaysOnItsStore;

    /**
     * Form values read off the store, keyed by field.
     *
     * @return array<string, mixed>
     */
    abstract protected function valuesFrom(Seller $store): array;

    /** Hands the validated form to this screen's Action. */
    abstract protected function save(Seller $store): void;

    /** This screen's own route, so a save returns to it. */
    abstract protected function routeName(): string;

    public function mount(): void
    {
        $this->form = $this->blankForm();
        $this->fillForm($this->valuesFrom($this->store()));
    }

    public function render(): View
    {
        $title = $this->formConfig()->title;

        return parent::render()->layoutData([
            'pageTitle' => $title,
            'breadcrumbs' => [['label' => 'My store'], ['label' => $title]],
        ]);
    }

    /**
     * Re-read on every use rather than held as component state: the store is
     * not editable from the browser, and a save writes to the row as it is
     * now rather than as it was when the screen was opened.
     */
    protected function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    /**
     * Returns to this same screen. There is no list to go back to, and a real
     * redirect is what makes the flash banner — which sits in the shared
     * layout, outside this component — actually appear.
     */
    protected function persist(): ?string
    {
        $this->save($this->store());

        session()->flash('success', "{$this->formConfig()->title} saved.");

        return route($this->routeName());
    }
}
