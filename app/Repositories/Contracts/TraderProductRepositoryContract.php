<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ProduceGrade;
use App\Models\TraderProduct;
use App\Trader\TraderOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** A trader's products, always inside one store or one nearby place. */
interface TraderProductRepositoryContract
{
    /** For the seller's list and its export. */
    public function query(TraderOwner $owner): Builder;

    public function find(int $id, TraderOwner $owner): ?TraderProduct;

    /** The product with this name, size or variety, and grade: two of them would be the same thing twice. */
    public function findSame(TraderOwner $owner, string $name, ?string $sizeVariety, ProduceGrade $grade): ?TraderProduct;

    /** @return Collection<int, TraderProduct> every one, in the order added */
    public function all(TraderOwner $owner): Collection;

    /** @return Collection<int, TraderProduct> what customers see, by name */
    public function active(TraderOwner $owner): Collection;

    /** The active ones on the trader's page, by name: every word of the search in the name or the size or variety. */
    public function shelf(TraderOwner $owner, string $search, ?ProduceGrade $grade): Builder;

    /** Counted against the admin's minimum to publish a store. */
    public function activeCountForSeller(int $sellerId): int;

    /** How many enquiries name this product. */
    public function enquiryCount(int $id): int;
}
