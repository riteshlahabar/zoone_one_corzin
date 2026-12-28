<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Livewire\Crud\Config\Field;
use App\Models\Item;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\ItemFiling;
use Closure;

/**
 * The item and service forms' Subcategory field (rules 10–12).
 *
 * The marketplace category is never chosen here: it is the signed-in store's
 * registered category. The dropdown lists only that category's active admin
 * subcategories, and the save re-checks the posted id against the same list,
 * so an id from anywhere else is refused.
 *
 * It is optional: left empty, the item is listed directly under the store's
 * main category (ItemFiling). Only variations need one.
 */
trait PicksSubcategory
{
    private function subcategoryField(): Field
    {
        return Field::view('category_id', 'Subcategory', 'seller-catalog::subcategory-field')
            ->required($this->subcategoryNeededFor() !== null)->width(6);
    }

    /** Why this item cannot do without a subcategory, or null when it may be left empty. */
    protected function subcategoryNeededFor(): ?string
    {
        return null;
    }

    /** What the seller is told under the field while it may be left empty. */
    protected function optionalSubcategoryNote(): string
    {
        return "Without a subcategory, the {$this->words()->noun} is listed under {$this->storeCategoryName()}.";
    }

    /** The store's registered marketplace category, for display. */
    public function storeCategoryName(): ?string
    {
        return $this->store()->loadMissing('category:id,name')->category?->name;
    }

    /** A store in several marketplace categories sees each subcategory under its category's name. */
    public function choosesAcrossCategories(): bool
    {
        return count($this->store()->marketplaceCategoryIds()) > 1;
    }

    /** @return array<int, string> id => name */
    public function subcategoryChoices(): array
    {
        return app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store());
    }

    protected function noSubcategoryChosen(): bool
    {
        return in_array($this->form['category_id'] ?? '', ['', null], true);
    }

    /**
     * The edited item's subcategory when ZooneOne has switched it off: its box
     * opens empty, and the seller is told so before a save moves the item.
     */
    protected function switchedOffSubcategory(): ?string
    {
        $item = $this->noSubcategoryChosen() ? $this->editedItem() : null;

        return $item === null || (int) $item->category_id === (int) $this->store()->category_id
            || array_key_exists((int) $item->category_id, $this->subcategoryChoices())
                ? null
                : $item->category?->name;
    }

    /** What the item is saved with: the chosen subcategory, else the store's main category. */
    private function chosenCategoryId(): int
    {
        return ItemFiling::categoryId($this->store(), $this->form['category_id'] ?? null);
    }

    /** @return array<string, mixed> */
    private function subcategoryRules(): array
    {
        // A store without a main category has nowhere to list an item without a subcategory.
        $needed = $this->store()->category_id === null || $this->subcategoryNeededFor() !== null;

        return ['form.category_id' => [$needed ? 'required' : 'nullable', $this->ownSubcategoryRule()]];
    }

    /** @return array<string, string> */
    private function subcategoryMessages(): array
    {
        return [
            'form.category_id.required' => $this->store()->category_id === null
                ? 'Your store has no marketplace category yet. Please contact ZooneOne.'
                : (string) $this->subcategoryNeededFor(),
        ];
    }

    /** Re-checked on save: an id posted from outside the listed options is refused. */
    private function ownSubcategoryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_scalar($value) || ! array_key_exists((int) $value, $this->subcategoryChoices())) {
                $fail('Choose one of the listed subcategories of your category.');
            }
        };
    }

    /** The saved subcategory, or empty when the item sits directly under the store's main category. */
    private function subcategoryValue(?Item $item): string
    {
        return $item === null || ! array_key_exists((int) $item->category_id, $this->subcategoryChoices())
            ? ''
            : (string) $item->category_id;
    }
}
