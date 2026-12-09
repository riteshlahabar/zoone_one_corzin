<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Livewire\Crud\Config\Field;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\SellerItemKinds;
use Illuminate\Validation\Rule;
use Modules\Seller\Shell\CurrentStore;

/**
 * What the product form and the service form share: the signed-in store,
 * its own rows only (findForSeller, so an {id} of another store is a 404),
 * its categories, the moderation panel's label, and — for a Both store on
 * the add screen — the Product / Service choice that swaps between them.
 *
 * A screen using this declares formKind(): the kind of item it writes.
 */
trait LoadsOwnCatalogItem
{
    public string $statusLabel = '';

    public string $statusColour = 'light';

    public ?string $statusReason = null;

    private ?Seller $ownStore = null;

    abstract protected function formKind(): ItemKind;

    /**
     * The Both store's choice on the add screen. Picking the other kind opens
     * the other form; a kind the store does not sell is ignored.
     */
    public function switchKind(string $kind): void
    {
        $target = ItemKind::tryFrom($kind);

        if ($target === null || $this->isEditing() || ! SellerItemKinds::allows($this->store(), $target)) {
            return;
        }

        $this->form['kind'] = $target->value;

        if ($target !== $this->formKind()) {
            $this->redirectRoute($this->createRouteFor($target), navigate: true);
        }
    }

    /** Whether the add screen shows the Product / Service choice. */
    public function choosesKind(): bool
    {
        return ! $this->isEditing() && SellerItemKinds::chooses($this->store());
    }

    /** @return list<Field> The choice, on a Both store's add screen only. */
    private function kindFields(): array
    {
        if (! $this->choosesKind()) {
            return [];
        }

        return [
            Field::view('kind', 'What are you adding?', 'seller-catalog::kind-field')
                ->required()->fullWidth(),
        ];
    }

    /** @return array<string, mixed> */
    private function kindRules(): array
    {
        if (! $this->choosesKind()) {
            return [];
        }

        return ['form.kind' => ['required', Rule::in([$this->formKind()->value])]];
    }

    /** @return array<string, string> */
    private function kindMessages(): array
    {
        return [
            'form.kind.required' => 'Choose whether you are adding a product or a service.',
            'form.kind.in' => 'Choose whether you are adding a product or a service.',
        ];
    }

    private function createRouteFor(ItemKind $kind): string
    {
        return $kind === ItemKind::Service ? 'seller.service.create' : 'seller.item.create';
    }

    private function editRouteFor(ItemKind $kind): string
    {
        return $kind === ItemKind::Service ? 'seller.service.edit' : 'seller.item.edit';
    }

    private function storeSells(ItemKind $kind): bool
    {
        return SellerItemKinds::allows($this->store(), $kind);
    }

    private function syncStatus(?Item $item): void
    {
        $status = $item?->status ?? ItemStatus::Draft;

        $this->statusLabel = $status->label();
        $this->statusColour = $status->colour();
        $this->statusReason = $item?->status_reason;
    }

    private function ownItem(int $id): ?Item
    {
        return app(ItemRepositoryContract::class)->findForSeller($id, (int) $this->store()->id);
    }

    private function store(): Seller
    {
        // Per request only: Livewire never serialises a private property.
        return $this->ownStore ??= app(CurrentStore::class)->withVertical() ?? abort(404);
    }

    /** @return array<int|string, string> Only the store's own super-category's. */
    private function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)
            ->categoryOptions((int) $this->store()->super_category_id);
    }
}
