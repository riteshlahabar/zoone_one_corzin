<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\ItemKind;
use App\Livewire\Crud\Config\Field;
use App\Models\Item;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use Closure;

/**
 * The Category field of the product and service forms: only this store's own
 * active categories of the form's kind. With none yet, the field shows a
 * link to create one and the save is refused on this field.
 *
 * The admin category is never chosen here: UpsertItemAction copies it from
 * the chosen store category's link.
 *
 * Needs formKind(), store(), itemId and ownItem() from the screen.
 */
trait PicksOwnSellerCategory
{
    private function sellerCategoryField(): Field
    {
        return Field::view('seller_category_id', 'Category', 'seller-catalog::seller-category-field')
            ->required()->width(6);
    }

    /** id => name for the dropdown; the item's current category stays listed even if deactivated. */
    public function sellerCategoryChoices(): array
    {
        return app(SellerCategoryRepositoryContract::class)
            ->options((int) $this->store()->id, $this->formKind(), $this->currentSellerCategoryId());
    }

    public function sellerCategoryCreateUrl(): string
    {
        return route($this->formKind() === ItemKind::Service
            ? 'seller.service-category.create' : 'seller.product-category.create');
    }

    public function sellerCategoryNoun(): string
    {
        return strtolower($this->formKind()->label()).' category';
    }

    /** @return array<string, mixed> */
    private function sellerCategoryRules(): array
    {
        return ['form.seller_category_id' => ['required', $this->ownSellerCategoryRule()]];
    }

    /** @return array<string, string> */
    private function sellerCategoryMessages(): array
    {
        return [
            'form.seller_category_id.required' => $this->sellerCategoryChoices() === []
                ? 'Create a '.$this->sellerCategoryNoun().' first, then choose it here.'
                : 'Choose the category this '.strtolower($this->formKind()->label()).' belongs in.',
        ];
    }

    private function currentSellerCategoryId(): ?int
    {
        $item = $this->itemId === null ? null : $this->ownItem((int) $this->itemId);

        return $item?->seller_category_id === null ? null : (int) $item->seller_category_id;
    }

    /** Re-checked on save: an id posted from outside the listed options is refused. */
    private function ownSellerCategoryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! array_key_exists((int) $value, $this->sellerCategoryChoices())) {
                $fail('Choose one of your own '.str($this->sellerCategoryNoun())->plural().'.');
            }
        };
    }

    private function sellerCategoryValue(?Item $item): string
    {
        return $item?->seller_category_id === null ? '' : (string) $item->seller_category_id;
    }
}
