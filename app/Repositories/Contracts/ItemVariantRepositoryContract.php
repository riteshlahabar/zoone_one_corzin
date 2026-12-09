<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;

/** Queries about product variants (other sizes / packs of one product). */
interface ItemVariantRepositoryContract
{
    /**
     * The given products of one store plus all of their variants, each
     * product followed by its own variants — the catalog export.
     *
     * @param  Builder<Item>  $products  Already scoped to the store and filtered.
     * @return Builder<Item>
     */
    public function withVariantsForExport(int $sellerId, Builder $products): Builder;

    /** A product's variant with this unit label (case ignored), or null. */
    public function findByLabel(Item $product, string $label): ?Item;
}
