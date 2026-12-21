<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\SellerDocumentType;
use App\Models\SellerDocument;
use Illuminate\Support\Collection;

/** Reads a seller account's own KYC papers; a store's FSSAI document is never among them. */
interface SellerDocumentRepositoryContract
{
    /** One KYC paper of this account, or null when the id is not the account's. */
    public function findKyc(int $accountId, int $documentId): ?SellerDocument;

    /** The paper this type currently holds, newest first. */
    public function currentKyc(int $accountId, SellerDocumentType $type): ?SellerDocument;

    /**
     * Every KYC paper of one type, newest first, with the account held for
     * the rest of the transaction so two changes cannot leave two papers.
     *
     * @return Collection<int, SellerDocument>
     */
    public function lockKyc(int $accountId, SellerDocumentType $type): Collection;

    /** @return iterable<string> the stored path of every account's shop photograph that is a picture, a few rows in memory at a time */
    public function shopPhotoPaths(): iterable;
}
