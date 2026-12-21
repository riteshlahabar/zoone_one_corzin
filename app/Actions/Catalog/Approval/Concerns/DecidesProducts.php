<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval\Concerns;

use App\Exceptions\ApprovalBlockedException;
use App\Models\Item;
use App\Models\User;

/**
 * What approving and rejecting share: only an admin decides, on a product
 * that still waits, and only on what that admin read.
 *
 * @property-read \App\Repositories\Contracts\ProductApprovalRepositoryContract $approvals
 * @property-read \App\Support\Approval\ReviewVersion $versions
 */
trait DecidesProducts
{
    private function assertAdmin(User $by): void
    {
        if (! $by->isAdmin()) {
            throw ApprovalBlockedException::notAdmin();
        }
    }

    /** Locks the row first, so of two admins the second finds it decided. */
    private function waitingProduct(int $productId, string $version): Item
    {
        $product = $this->approvals->lock($productId);

        if ($product === null || ! $product->awaitsApproval()) {
            throw ApprovalBlockedException::alreadyDecided();
        }

        if (! hash_equals($this->versions->of($product), $version)) {
            throw ApprovalBlockedException::changed();
        }

        return $product;
    }

    /** A listing ZooneOne deactivated keeps the reason it was given for that. */
    private function reasonKept(Item $product): ?string
    {
        return $product->is_stock_blocked ? $product->status_reason : null;
    }
}
