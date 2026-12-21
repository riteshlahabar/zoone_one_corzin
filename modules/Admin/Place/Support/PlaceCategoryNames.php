<?php

declare(strict_types=1);

namespace Modules\Admin\Place\Support;

use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * The category and subcategory an import file names, matched without regard to
 * capitals. The categories are read once for the whole file. Every refusal
 * says what to change in the row.
 */
final class PlaceCategoryNames
{
    /** @var Collection<int, Category>|null marketplace categories with their subcategories */
    private ?Collection $categories = null;

    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    /** @throws InvalidArgumentException */
    public function category(string $name): Category
    {
        $this->categories ??= $this->catalog->marketplaceCategoryQuery()->with('children')->ordered()->get()->toBase();

        return $this->only($this->categories, $name, 'marketplace category', 'Marketplace Categories');
    }

    /** @throws InvalidArgumentException */
    public function subcategory(Category $category, string $name): Category
    {
        return $this->only($category->children, $name, "subcategory of \"{$category->name}\"", 'Subcategories');
    }

    /** @param  Collection<int, Category>  $among */
    private function only(Collection $among, string $name, string $what, string $page): Category
    {
        $found = $among->filter(fn (Category $c): bool => self::plain($c->name) === self::plain($name))->values();

        return match ($found->count()) {
            1 => $found->first(),
            0 => throw new InvalidArgumentException("There is no {$what} named \"{$name}\". Use a name from the {$page} page, or add it there first."),
            default => throw new InvalidArgumentException("More than one {$what} is named \"{$name}\". Rename one on the {$page} page first."),
        };
    }

    private static function plain(string $name): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($name)));
    }
}
