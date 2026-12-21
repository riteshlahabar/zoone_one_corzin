<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Livewire\Concerns;

use App\Models\Place;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Modules\Admin\Place\Livewire\PlaceFormFields;

/**
 * The Category and Subcategory of the place form. Only active ones are
 * offered, plus the ones the place already has, so a place whose category was
 * switched off can still be edited.
 */
trait ChoosesPlaceCategory
{
    #[Locked]
    public ?int $savedCategoryId = null;

    #[Locked]
    public ?int $savedSubcategoryId = null;

    private function loadCategory(Place $place): void
    {
        $this->savedCategoryId = (int) $place->category_id;
        $this->savedSubcategoryId = $place->subcategory_id === null ? null : (int) $place->subcategory_id;
    }

    /** A subcategory belongs to one category: another category starts it afresh. */
    private function categoryChanged(): void
    {
        $this->form['subcategory_id'] = '';
        $this->resetValidation(['form.category_id', 'form.subcategory_id']);
    }

    /** @return array<int, string> */
    private function categoryOptions(): array
    {
        return $this->withSaved(app(CatalogRepositoryContract::class)->activeCategoryOptions(), $this->savedCategoryId, null);
    }

    /** @return array<int, string> of the chosen category; none until one is chosen */
    private function subcategoryOptions(): array
    {
        $categoryId = $this->chosenCategoryId();

        return $categoryId === null ? []
            : $this->withSaved(app(CatalogRepositoryContract::class)->subcategoryOptions($categoryId), $this->savedSubcategoryId, $categoryId);
    }

    private function chosenCategoryId(): ?int
    {
        $chosen = $this->form['category_id'] ?? '';

        return is_numeric($chosen) ? (int) $chosen : null;
    }

    /**
     * @param  array<int, string>  $options
     * @return array<int, string>
     */
    private function withSaved(array $options, ?int $savedId, ?int $parentId): array
    {
        if ($savedId === null || isset($options[$savedId])) {
            return $options;
        }

        $saved = app(CatalogRepositoryContract::class)->findCategory($savedId);
        $belongs = $saved !== null && ($saved->parent_id === null ? null : (int) $saved->parent_id) === $parentId;

        return $belongs ? $options + [$savedId => $saved->name.' (switched off)'] : $options;
    }

    /** @return array<string, list<mixed>> */
    private function categoryRules(): array
    {
        return [
            'form.category_id' => ['required', 'integer', Rule::in(array_keys($this->categoryOptions()))],
            'form.subcategory_id' => ['nullable', 'integer', Rule::in(array_keys($this->subcategoryOptions()))],
        ];
    }

    /** @return array<string, string> */
    private function categoryMessages(): array
    {
        return [
            'form.category_id.required' => $this->categoryOptions() === [] ? PlaceFormFields::NO_CATEGORIES : 'Choose the category of this place.',
            'form.category_id.integer' => 'Choose a category from the list.',
            'form.category_id.in' => 'Choose a category from the list.',
            'form.subcategory_id.integer' => 'Choose a subcategory from the list.',
            'form.subcategory_id.in' => 'Choose a subcategory of the chosen category, or leave it blank.',
        ];
    }
}
