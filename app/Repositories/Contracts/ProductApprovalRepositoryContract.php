<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Item;
use App\Models\ItemChangeRequest;
use Illuminate\Database\Eloquent\Builder;

/**
 * Products waiting for ZooneOne: new ones and changes to approved ones.
 * Reads across every store unless a seller id is asked for; the queue and
 * review reads belong to the admin panel only.
 */
interface ProductApprovalRepositoryContract
{
    /** The admin list: everything waiting or refused. The screen narrows and sorts it. */
    public function queue(): Builder;

    public function waitingCount(): int;

    /** New products of one store that wait for their first approval. */
    public function newCountForSeller(int $sellerId): int;

    /** The longest waiting product, leaving one out. */
    public function nextWaiting(?int $exceptId = null): ?int;

    /** One product with everything the review page shows; null for a service or a variation. */
    public function findForReview(int $id): ?Item;

    /**
     * The product's row, locked until the transaction ends, so a decision and
     * an edit of the same product happen one after the other. Null when it is
     * gone, or belongs to another store than the one named.
     */
    public function lock(int $id, ?int $sellerId = null): ?Item;

    /** The change of one product, waiting or refused. */
    public function changeOf(int $itemId): ?ItemChangeRequest;

    /** Whether a change still names this stored photo, so its file must stay. */
    public function proposesPhoto(string $path): bool;
}
