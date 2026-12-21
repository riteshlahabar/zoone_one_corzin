<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\DeleteItemVariantAction;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ProposedVariants;
use Illuminate\Support\Facades\DB;

/**
 * Removes a variation: a saved one at once, with whatever change waited for
 * it, or a new one that ZooneOne has not approved yet.
 */
final class RemoveOwnVariantAction
{
    public function __construct(
        private readonly DeleteItemVariantAction $delete,
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly WriteItemChangeAction $write,
    ) {}

    /** The variation is one of the seller's own, loaded by the screen. */
    public function saved(Item $variant): void
    {
        DB::transaction(function () use ($variant): void {
            $live = $this->approvals->lock((int) $variant->parent_item_id, (int) $variant->seller_id);
            $change = $live === null ? null : $this->approvals->changeOf((int) $live->id)?->change();
            $this->delete->handle($variant);

            if ($live !== null && $change !== null && isset($change->variants[(int) $variant->id])) {
                $live->refresh();
                $this->write->handle($live, $change->with([
                    'variants' => array_diff_key($change->variants, [(int) $variant->id => true]),
                ]), resend: false);
            }
        });
    }

    /** @return bool whether it was still waiting */
    public function waiting(int $productId, int $sellerId, string $key): bool
    {
        return DB::transaction(function () use ($productId, $sellerId, $key): bool {
            $live = $this->approvals->lock($productId, $sellerId);
            $change = $live === null ? null : $this->approvals->changeOf((int) $live->id)?->change();

            if ($live === null || $change?->newVariant($key) === null) {
                return false;
            }

            $this->write->handle($live, ProposedVariants::without($change, $key));

            return true;
        });
    }
}
