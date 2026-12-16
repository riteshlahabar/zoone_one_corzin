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

/** An admin turning a refund request down. The customer is owed a reason. */
final class RejectRefundRequestAction
{
    public function __construct(private readonly RefundRequestLock $lock) {}

    /** @throws RefundBlockedException */
    public function handle(RefundRequest $request, User $admin, string $note): RefundRequest
    {
        $note = trim($note);

        if ($note === '') {
            throw new InvalidArgumentException('A rejection needs a reason.');
        }

        return $this->lock->run($request, fn (): RefundRequest => DB::transaction(function () use ($request, $admin, $note): RefundRequest {
            $locked = RefundRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if (! $locked->isPending()) {
                throw RefundBlockedException::alreadyDecided();
            }

            if ($locked->isSentButNotRecorded()) {
                throw RefundBlockedException::alreadySent();
            }

            $locked->forceFill([
                'status' => RefundRequestStatus::Rejected->value,
                'decision_note' => mb_substr($note, 0, 1000),
                'decided_by' => $admin->getKey(),
                'decided_at' => IstDate::now(),
            ])->save();

            return $locked->refresh();
        }));
    }
}
