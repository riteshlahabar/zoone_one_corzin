<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Concerns;

use App\Actions\Catalog\Data\CategoryData;
use App\Enums\BusinessType;
use App\Models\Category;
use InvalidArgumentException;

/**
 * The two-level rule shared by create and update: a parent must be a
 * marketplace (top-level) category, a subcategory takes its parent's
 * super-category, and names are unique per level.
 *
 * Refusals are InvalidArgumentExceptions whose code names the form field.
 */
trait GuardsCategoryLevels
{
    public const FIELD_PARENT = 1;

    public const FIELD_VERTICAL = 2;

    public const FIELD_NAME = 3;

    /** A subcategory inherits its parent's business type; a marketplace category needs one. */
    private function placed(CategoryData $data, ?Category $self = null): CategoryData
    {
        if ($data->parentId === null) {
            if ($data->businessType === null) {
                $this->refuse(self::FIELD_VERTICAL, 'Choose '.BusinessType::choices().' for this marketplace category.');
            }

            return $data;
        }

        if ($self !== null && $data->parentId === (int) $self->id) {
            $this->refuse(self::FIELD_PARENT, 'A category cannot be its own marketplace category.');
        }

        $parent = Category::query()->find($data->parentId);

        if ($parent === null || $parent->parent_id !== null) {
            $this->refuse(self::FIELD_PARENT, 'Choose a marketplace category. Subcategories cannot have subcategories.');
        }

        return $data->withoutBusinessType();
    }

    private function assertNameFree(CategoryData $data, ?int $ignoreId = null): void
    {
        if ($this->catalog->categoryNameTaken($data->name, $data->parentId, $ignoreId)) {
            $this->refuse(self::FIELD_NAME, $data->parentId === null
                ? 'A marketplace category with this name already exists.'
                : 'This category already has a subcategory with this name.');
        }
    }

    private function refuse(int $field, string $message): never
    {
        throw new InvalidArgumentException($message, $field);
    }
}
