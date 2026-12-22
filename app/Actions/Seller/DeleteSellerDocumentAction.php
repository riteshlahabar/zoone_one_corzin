<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Models\User;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\SellerDocumentRepositoryContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A seller deleting one of its KYC papers, at any status. The row goes with
 * its history line; the private file and its small copy go once that has committed, so a
 * failed delete never leaves a row without its file.
 */
final class DeleteSellerDocumentAction
{
    public function __construct(
        private readonly SellerDocumentRepositoryContract $documents,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** False when the account holds no such paper (already deleted, or never its own). */
    public function handle(SellerAccount $account, SellerDocumentType $type, User $by): bool
    {
        $removed = DB::transaction(function () use ($account, $type, $by): Collection {
            $papers = $this->documents->lockKyc((int) $account->id, $type);
            $current = $papers->first();

            if ($current === null) {
                return $papers;
            }

            $papers->each(fn (SellerDocument $paper) => $paper->delete());

            $this->history->forAccount(
                accountId: (int) $account->id,
                event: SellerEvent::KycDocumentDeleted,
                by: $by,
                meta: [
                    'document' => $type->label(),
                    'file' => $current->original_name,
                    'status_before' => $current->statusLabel(),
                ],
            );

            return $papers;
        });

        Storage::disk('local')->delete(SmallCopy::with($removed->pluck('path'), 'local'));

        return $removed->isNotEmpty();
    }
}
