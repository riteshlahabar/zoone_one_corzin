<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\SubmitItemForReviewAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemStatus;
use App\Exceptions\ItemTransitionDeniedException;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/**
 * Add or edit one of this store's own items. Create and edit are one screen,
 * because they validate the same fields and call the same Action.
 *
 * Three things a seller cannot do here, by construction rather than by rule:
 *
 *  - Reach another store's row. The edit route carries an `{id}`, so it is the
 *    one seller screen that could be an IDOR; mount() loads through
 *    findForSeller(), which simply does not return someone else's item.
 *  - Choose the store. seller_id comes from the session, never from the form.
 *  - Publish. Status is not a field and ItemData holds none — the only move
 *    offered is handing the row to ZooneOne for review.
 */
#[Layout('cuba.layouts.master')]
final class ItemForm extends ResourceForm
{
    /** Paise are an unsignedInteger, so a larger rupee amount cannot be stored. */
    private const MAX_RUPEES = 42949672;

    public ?int $itemId = null;

    /** Moderation state, for the status panel inside the form. */
    public string $statusLabel = '';

    public string $statusColour = 'light';

    public ?string $statusReason = null;

    public bool $canSendForReview = false;

    public function mount(?int $id = null): void
    {
        $this->form = $this->blankForm();

        if ($id === null) {
            $this->form['is_in_stock'] = true;
            $this->syncStatus(null);

            return;
        }

        $item = $this->ownItem($id);

        // 404, not 403: a store has no business learning the row exists.
        abort_if($item === null, 404);

        $this->itemId = (int) $item->id;
        $this->fillForm($this->valuesFrom($item));
        $this->syncStatus($item);
    }

    public function render(): View
    {
        $title = $this->isEditing() ? 'Edit item' : 'Add item';

        return parent::render()->layoutData([
            'pageTitle' => $title,
            'breadcrumbs' => [
                ['label' => 'Catalog', 'route' => 'seller.item.index'],
                ['label' => $title],
            ],
        ]);
    }

    /**
     * Hands the row to ZooneOne for a decision — the seller's one moderation
     * move. Saving and submitting are separate buttons on purpose: a draft is
     * edited many times before it is ready to be seen.
     */
    public function sendForReview(): void
    {
        $item = $this->itemId === null ? null : $this->ownItem($this->itemId);

        if ($item === null) {
            session()->flash('error', 'Save the item first, then send it for review.');

            return;
        }

        try {
            $submitted = app(SubmitItemForReviewAction::class)->handle($item, auth()->user());
            $this->syncStatus($submitted);
            session()->flash('success', '"'.$submitted->name.'" was sent to ZooneOne for review.');
        } catch (ItemTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function isEditing(): bool
    {
        return $this->itemId !== null;
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make($this->isEditing() ? 'Edit item' : 'Add item')
            ->subtitle('A new item starts as a draft. ZooneOne publishes it once you send it for review.')
            ->section('Item', [
                Field::select('category_id', 'Category', $this->categoryOptions())->required()->width(6)
                    ->hint('Only categories inside your own store category are listed.'),
                Field::text('name', 'Item name')->required()->width(6),
                Field::text('unit_label', 'Selling unit')->required()->width(4)
                    ->placeholder('1 kg')
                    ->hint('What one of these is: 1 kg, 500 ml, 1 plate.'),
                Field::money('price_rupees', 'Price')->required()->width(4),
                Field::text('sku', 'SKU')->width(4)
                    ->hint('Optional. Your own code for this item.'),
                Field::text('slug', 'URL slug')->width(6)
                    ->hint('Optional — left blank, it is made from the name.'),
                Field::checkbox('is_in_stock', 'In stock')->width(6),
                Field::textarea('description', 'Description')
                    ->hint('Shown to customers. Optional, but it sells better with one.'),
            ])
            ->section('Moderation', [
                Field::view('status', 'Status', 'seller-catalog::review-field'),
            ])
            ->submitLabel($this->isEditing() ? 'Save item' : 'Create item')
            ->cancelRoute('seller.item.index');
    }

    protected function rules(): array
    {
        return [
            'form.category_id' => [
                'required',
                // Scoped to the store's own vertical, so a category id posted
                // from outside the listed options is refused rather than hidden.
                Rule::exists('categories', 'id')
                    ->where('super_category_id', (int) $this->store()->super_category_id),
            ],
            'form.name' => ['required', 'string', 'max:150'],
            'form.unit_label' => ['required', 'string', 'max:40'],
            'form.price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'form.sku' => ['nullable', 'string', 'max:60'],
            'form.slug' => ['nullable', 'string', 'max:160', 'alpha_dash'],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.is_in_stock' => ['boolean'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'form.category_id.required' => 'Choose the category this item belongs in.',
            'form.category_id.exists' => 'That category is not one your store can list under.',
            'form.name.required' => 'Enter the name customers will see.',
            'form.name.max' => 'The item name cannot exceed 150 characters.',
            'form.unit_label.required' => 'Enter what one of these is, such as 1 kg or 1 plate.',
            'form.price_rupees.required' => 'Enter the price in rupees.',
            'form.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'form.price_rupees.min' => 'A price cannot be negative.',
            'form.price_rupees.max' => 'That price is beyond what the price column can hold.',
            'form.slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'form.description.max' => 'Keep the description under 2000 characters.',
        ];
    }

    protected function persist(): ?string
    {
        $store = $this->store();
        $item = $this->itemId === null ? null : $this->ownItem($this->itemId);

        // An edit of a row that stopped being ours between load and save.
        if ($this->itemId !== null && $item === null) {
            session()->flash('error', 'That item is no longer in your catalog.');

            return route('seller.item.index');
        }

        $data = ItemData::fromArray([
            ...$this->form,
            // Always the signed-in store. The form carries no field for this.
            'seller_id' => (int) $store->id,
        ]);

        if ($this->slugTaken($data->slug, (int) $store->id)) {
            // A rule the validator cannot express, shown on the field it concerns.
            $this->addError('form.slug', 'You already have an item with this slug. Choose another.');
            $this->focusFirstInvalid();

            return null;
        }

        $saved = app(UpsertItemAction::class)->handle($data, $item);

        session()->flash('success', '"'.$saved->name.'" saved.');

        // Back to itself, not the list: the next thing a seller does with a new
        // draft is send it for review, and that button is on this screen.
        return route('seller.item.edit', ['id' => $saved->id]);
    }

    /** @return array<string, mixed> */
    private function valuesFrom(Item $item): array
    {
        return [
            'category_id' => (string) $item->category_id,
            'name' => $item->name,
            'unit_label' => $item->unit_label,
            'price_rupees' => $item->price()->toRupees(),
            'sku' => $item->sku ?? '',
            'slug' => $item->slug,
            'description' => $item->description ?? '',
            'is_in_stock' => (bool) $item->is_in_stock,
        ];
    }

    /**
     * Scoped to this store: two shops may both sell a "masala-dosa", so a slug
     * is unique within one catalog rather than marketplace-wide.
     */
    private function slugTaken(string $slug, int $sellerId): bool
    {
        return app(ItemRepositoryContract::class)->slugExists($slug, $sellerId, $this->itemId);
    }

    private function syncStatus(?Item $item): void
    {
        $status = $item?->status ?? ItemStatus::Draft;

        $this->statusLabel = $status->label();
        $this->statusColour = $status->colour();
        $this->statusReason = $item?->status_reason;

        // Read off the item's own transition table, so the button appears for a
        // draft and for a rejected row, and never for one already queued.
        $this->canSendForReview = $item !== null
            && in_array(ItemStatus::PendingReview, $status->allowedTransitions(), true);
    }

    private function ownItem(int $id): ?Item
    {
        return app(ItemRepositoryContract::class)->findForSeller($id, (int) $this->store()->id);
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    /** @return array<int|string, string> */
    private function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)
            ->categoryOptions((int) $this->store()->super_category_id);
    }
}
