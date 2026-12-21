<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Enums\ChangeOutcome;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ProposedChange;
use Illuminate\Support\Facades\DB;

/** The seller takes back a waiting change, or discards a refused one. What customers see stays as it is. */
final class CancelItemChangeAction
{
    public function __construct(
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly WriteItemChangeAction $write,
    ) {}

    /** @return bool whether there was a change to take back */
    public function handle(int $productId, int $sellerId): bool
    {
        return DB::transaction(function () use ($productId, $sellerId): bool {
            $live = $this->approvals->lock($productId, $sellerId);

            return $live !== null && $this->write->handle($live, new ProposedChange) === ChangeOutcome::Dropped;
        });
    }
}
