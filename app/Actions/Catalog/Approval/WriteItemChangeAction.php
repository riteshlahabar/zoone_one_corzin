<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\DeleteUnusedItemPhotosAction;
use App\Enums\ChangeOutcome;
use App\Enums\ItemChangeStatus;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ProposedChange;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * Writes the one change an approved product can have waiting: replaces the
 * earlier one, or removes it when nothing differs any more. Photo files only
 * the earlier one named are deleted. The live product is not touched.
 *
 * The caller holds the product's row (ProductApprovalRepository::lock).
 */
final class WriteItemChangeAction
{
    public function __construct(
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly DeleteUnusedItemPhotosAction $photos,
    ) {}

    /** @param  bool  $resend  false when a refused change only lost a part with its variation: it stays refused */
    public function handle(Item $live, ProposedChange $change, bool $resend = true): ChangeOutcome
    {
        return DB::transaction(function () use ($live, $change, $resend): ChangeOutcome {
            $request = $this->approvals->changeOf((int) $live->id);
            $before = $request?->change();

            if ($change->isEmpty()) {
                if ($request === null) {
                    return ChangeOutcome::None;
                }

                $request->delete();
                $this->stamp($live, null);
                $outcome = ChangeOutcome::Dropped;
            } elseif ($request !== null && $before !== null && $change->equals($before)) {
                return $request->isPending() ? ChangeOutcome::Waiting : ChangeOutcome::Refused;
            } elseif ($request !== null && ! $request->isPending() && ! $resend) {
                $request->forceFill(['proposed' => $change->toArray()])->save();
                $outcome = ChangeOutcome::Refused;
            } else {
                // A correction keeps its place in the queue; a new or refused one joins the end.
                $since = $request?->isPending() ? $live->approval_requested_at : null;
                ($request ?? new ItemChangeRequest)->forceFill([
                    'item_id' => (int) $live->id,
                    'seller_id' => (int) $live->seller_id,
                    'status' => ItemChangeStatus::Pending->value,
                    'proposed' => $change->toArray(),
                    'reason' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ])->save();
                $this->stamp($live, $since ?? IstDate::now());
                $outcome = ChangeOutcome::Sent;
            }

            $unused = array_diff($before?->photoPaths() ?? [], $change->photoPaths());
            DB::afterCommit(fn () => $this->photos->handle($unused, (int) $live->seller_id));
            $live->unsetRelation('changeRequest');

            return $outcome;
        });
    }

    private function stamp(Item $live, mixed $at): void
    {
        $live->forceFill(['approval_requested_at' => $at])->save();
    }
}
