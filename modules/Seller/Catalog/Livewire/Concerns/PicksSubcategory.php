<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Livewire\Crud\Config\Field;
use App\Models\Item;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Closure;

/**
 * The item and service forms' Subcategory field (rules 10–12).
 *
 * The marketplace category is never chosen here: it is the signed-in store's
 * registered category. The dropdown lists only that category's active admin
 * subcategories, and the save re-checks the posted id against the same list,
 * so an id from anywhere else is refused.
 */
trait PicksSubcategory
{
    private function subcategoryField(): Field
    {
        return Field::view('category_id', 'Subcategory', 'seller-catalog::subcategory-field')
            ->required()->width(6);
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

    /** @return array<string, mixed> */
    private function subcategoryRules(): array
    {
        return ['form.category_id' => ['required', $this->ownSubcategoryRule()]];
    }

    /** @return array<string, string> */
    private function subcategoryMessages(): array
    {
        return [
            'form.category_id.required' => $this->subcategoryChoices() === []
                ? 'There are no subcategories for your category yet. Please contact ZooneOne to add one.'
                : 'Choose the subcategory this '.strtolower($this->formKind()->label()).' belongs in.',
        ];
    }

    /** Re-checked on save: an id posted from outside the listed options is refused. */
    private function ownSubcategoryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! array_key_exists((int) $value, $this->subcategoryChoices())) {
                $fail('Choose one of the listed subcategories of your category.');
            }
        };
    }

    /** The saved subcategory, or empty when the item still sits on a top-level category. */
    private function subcategoryValue(?Item $item): string
    {
        return $item === null || ! array_key_exists((int) $item->category_id, $this->subcategoryChoices())
            ? ''
            : (string) $item->category_id;
    }
}
