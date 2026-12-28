<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Livewire\Crud\Concerns\WithRowByRowImport;
use App\Livewire\Crud\Import\ImportSheet;
use App\Models\Item;
use App\Support\Approval\ProposedProduct;
use App\Support\CsvCell;
use App\Support\ItemFiling;
use RuntimeException;

/**
 * The item import's subcategory rule for "Variant of" rows: a product with
 * other sizes, colours or packs needs a subcategory (ItemFiling). Rows are
 * saved one by one, so the file is looked through first: a product row without
 * a subcategory is refused together with its variant rows, and one error file
 * has them all.
 */
trait ChecksVariantSubcategory
{
    use WithRowByRowImport {
        writeImport as private writeEachRow;
    }

    /** @var array<string, true> names this file adds variant rows to, lower case */
    private array $importParents = [];

    /** @var array<string, true> those refused for having no subcategory */
    private array $importParentsRefused = [];

    protected function writeImport(ImportSheet $sheet): void
    {
        $parents = array_filter(array_map(fn (array $row): string => $this->importName($row['variant_of'] ?? ''), $sheet->values()));
        $this->importParents = array_fill_keys($parents, true);

        $this->writeEachRow($sheet);
    }

    /** A product row about to be saved. */
    private function assertParentHasSubcategory(string $name, int $categoryId, ?Item $existing): void
    {
        if (! isset($this->importParents[$this->importName($name)])) {
            return;
        }

        $kept = $existing !== null && (int) $existing->category_id === $categoryId;

        if (! ItemFiling::hasSubcategory($kept ? $this->proposedCategoryId($existing) : $categoryId)) {
            $this->importParentsRefused[$this->importName($name)] = true;
            $this->refuseWithoutSubcategory($name);
        }
    }

    /** A variant row whose product row was refused above: said again, not "no such product". */
    private function assertParentNotRefused(string $name): void
    {
        if (isset($this->importParentsRefused[$this->importName($name)])) {
            $this->refuseWithoutSubcategory($name);
        }
    }

    /** One more size or pack of a product saved without a subcategory. One it already has may still take a price or stock. */
    private function assertVariantHasSubcategory(Item $product, ?Item $existing): void
    {
        if ($existing === null && ! ItemFiling::hasSubcategory($this->proposedCategoryId($product))) {
            $this->refuseWithoutSubcategory((string) $product->name);
        }
    }

    /** A subcategory that waits for ZooneOne's approval counts: the variant row waits with it. */
    private function proposedCategoryId(Item $product): int
    {
        return (int) ProposedProduct::of($product, $product->isApprovedProduct() ? $product->changeRequest?->change() : null)->category_id;
    }

    private function refuseWithoutSubcategory(string $name): never
    {
        $options = $this->foodStore() ? 'portions depend on it' : 'size, colour and other options depend on it';

        throw new RuntimeException("\"{$name}\" needs a subcategory, because {$options}. Fill in the subcategory on its own row, or choose it on its edit screen.");
    }

    private function importName(mixed $cell): string
    {
        return mb_strtolower(trim(CsvCell::raw((string) $cell)));
    }
}
