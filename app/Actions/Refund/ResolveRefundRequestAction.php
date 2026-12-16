<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Enums\RefundRequestStatus;
use App\Exceptions\RefundBlockedException;
use App\Models\RefundRequest;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * An admin settling a replacement or missing-item request with no refund:
 * the store resends the goods. Only the decision is recorded — the order stays
 * Delivered, so no status change, no gateway call and no ledger entry.
 */
final class ResolveRefundRequestAction
{
    public function __construct(private readonly RefundRequestLock $lock) {}

    /** @throws RefundBlockedException */
    public function handle(RefundRequest $request, User $admin, string $note): RefundRequest
    {
        $note = trim($note);

        if ($note === '') {
            throw new InvalidArgumentException('A resolution needs a note for the customer.');
        }

        return $this->lock->run($request, fn (): RefundRequest => DB::transaction(function () use ($request, $admin, $note): RefundRequest {
            $locked = RefundRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if (! $locked->isPending()) {
                throw RefundBlockedException::alreadyDecided();
            }

            if ($locked->isSentButNotRecorded()) {
                throw RefundBlockedException::alreadySent();
            }

            if (! $locked->request_type->resolvableWithoutRefund()) {
                throw RefundBlockedException::notResolvableWithoutRefund();
            }

            $locked->forceFill([
                'status' => RefundRequestStatus::Resolved->value,
                'decision_note' => mb_substr($note, 0, 1000),
                'decided_by' => $admin->getKey(),
                'decided_at' => IstDate::now(),
            ])->save();

            return $locked->refresh();
        }));
    }
}
