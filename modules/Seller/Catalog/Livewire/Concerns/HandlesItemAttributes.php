<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Enums\AttributeInputType;
use App\Livewire\Crud\Config\Field;
use App\Models\CatalogAttribute;
use App\Models\Item;
use Illuminate\Support\Collection;

/**
 * The admin-defined specifications of the chosen subcategory on the item and
 * service forms (points 16, 46, 50): loaded when the subcategory is picked,
 * validated with the same rules the save action checks again, and stored by
 * SaveItemAttributeValuesAction.
 */
trait HandlesItemAttributes
{
    /** @var array<int|string, mixed> Keyed by attribute id. */
    public array $attrs = [];

    /** The seller's confirmation to drop values that no longer apply. */
    public bool $removeStaleAttributes = false;

    /** Whether the form is for a Variable product (its variation attributes are chosen per variation). */
    protected function variableForm(): bool
    {
        return false;
    }

    /** @return Collection<int, CatalogAttribute> */
    public function attributeDefinitions(): Collection
    {
        $subcategoryId = (int) ($this->form['category_id'] ?? 0);

        if ($subcategoryId === 0 || ! array_key_exists($subcategoryId, $this->subcategoryChoices())) {
            return collect();
        }

        return app(SaveItemAttributeValuesAction::class)->definitions($subcategoryId, $this->variableForm());
    }

    /** @return list<string> Saved values that do not apply to the current subcategory and type. */
    public function staleAttributeNames(): array
    {
        $item = $this->editedItem();

        return $item === null ? [] : app(SaveItemAttributeValuesAction::class)
            ->incompatibleNames($item, $this->attributeDefinitions());
    }

    /** The Specifications section, only when there is something to show. @return list<Field> */
    private function attributeSectionFields(): array
    {
        return $this->attributeDefinitions()->isEmpty() && $this->staleAttributeNames() === []
            ? []
            : [Field::view('attributes', 'Specifications', 'seller-catalog::attributes-field')
                ->errorPrefixes('attrs.', 'removeStaleAttributes')];
    }

    /** Clears unsaved values of attributes that the new subcategory does not have. */
    public function updatedFormCategoryId(): void
    {
        $this->keepApplicableAttributes();
    }

    private function keepApplicableAttributes(): void
    {
        $this->removeStaleAttributes = false;

        // Without a subcategory none is shown or saved. What was typed stays,
        // for a seller who picks the same subcategory again.
        if ($this->noSubcategoryChosen()) {
            return;
        }

        $definitions = $this->attributeDefinitions();
        $this->attrs = array_intersect_key($this->attrs, array_flip($definitions->pluck('id')->all()));
        $this->prepareMultiSelects($definitions);
    }

    /** A multiple selection binds to a list, never a lone checkbox boolean. */
    private function prepareMultiSelects(Collection $definitions): void
    {
        foreach ($definitions as $attribute) {
            if ($attribute->input_type === AttributeInputType::MultiSelect && ! is_array($this->attrs[$attribute->id] ?? null)) {
                $this->attrs[$attribute->id] = [];
            }
        }
    }

    /** @return array<string, mixed> */
    private function attributeRules(): array
    {
        return [
            ...app(SaveItemAttributeValuesAction::class)->rules($this->attributeDefinitions()),
            ...($this->staleAttributeNames() === [] ? [] : ['removeStaleAttributes' => ['accepted']]),
        ];
    }

    /** @return array<string, string> */
    private function attributeMessages(): array
    {
        return [
            ...app(SaveItemAttributeValuesAction::class)->messages($this->attributeDefinitions()),
            'removeStaleAttributes.accepted' => 'Tick the box to confirm removing the details that no longer apply.',
        ];
    }

    /** @param  array<int, mixed>|null  $proposed  a change's own values, when it has any */
    private function loadAttributes(Item $item, ?array $proposed = null): void
    {
        $this->attrs = $proposed ?? app(SaveItemAttributeValuesAction::class)->formValues($item);
        $this->prepareMultiSelects($this->attributeDefinitions());
    }

    private function persistAttributes(Item $saved): void
    {
        app(SaveItemAttributeValuesAction::class)->handle($saved, $this->attrs, $this->removeStaleAttributes);
        $this->removeStaleAttributes = false;
    }

    private function editedItem(): ?Item
    {
        return $this->itemId === null ? null : $this->ownItem((int) $this->itemId);
    }
}
