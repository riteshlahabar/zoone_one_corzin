<?php

declare(strict_types=1);

namespace Modules\Admin\Category;

use App\Models\Category;

/**
 * Which of the two category levels an admin screen works on. The route fixes
 * it (or, when editing, the record itself), never the browser.
 */
enum CategoryLevel: string
{
    case Marketplace = 'marketplace';
    case Subcategory = 'subcategory';

    public static function of(Category $category): self
    {
        return $category->isRoot() ? self::Marketplace : self::Subcategory;
    }

    public function isSubcategory(): bool
    {
        return $this === self::Subcategory;
    }

    /** URL segment under /admin. */
    public function path(): string
    {
        return $this->isSubcategory() ? 'subcategories' : 'categories';
    }

    /** "category.index" or "subcategory.index"; the admin. prefix is the route file's. */
    public function routeName(string $screen): string
    {
        return $this->noun().'.'.$screen;
    }

    /** What the screens call one record. */
    public function noun(): string
    {
        return $this->isSubcategory() ? 'subcategory' : 'category';
    }
}
