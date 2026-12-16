<?php

declare(strict_types=1);

namespace App\Actions\Refund;

use App\Exceptions\RefundBlockedException;
use App\Models\RefundRequest;
use Illuminate\Support\Facades\Cache;

/**
 * One refund decision on an order at a time. Approving calls the gateway
 * outside the database transaction, so a row lock alone would let a second
 * click, or a rejection, in while the money is on its way. Per order, because
 * what one request gives back depends on what was refunded before it.
 */
final class RefundRequestLock
{
    /** Longer than the gateway's own timeout; a crashed request frees itself after it. */
    private const SECONDS = 120;

    /**
     * @template T
     *
     * @param  callable(): T  $decide
     * @return T
     *
     * @throws RefundBlockedException
     */
    public function run(RefundRequest $request, callable $decide): mixed
    {
        $lock = Cache::lock('refund-order:'.$request->order_id, self::SECONDS);

        if (! $lock->get()) {
            throw RefundBlockedException::beingProcessed();
        }

        try {
            return $decide();
        } finally {
            $lock->release();
        }
    }
}
