<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\SellerDocumentType;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Repositories\Contracts\SellerDocumentRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SellerDocumentRepository implements SellerDocumentRepositoryContract
{
    public function findKyc(int $accountId, int $documentId): ?SellerDocument
    {
        return $this->kyc($accountId)->find($documentId);
    }

    public function currentKyc(int $accountId, SellerDocumentType $type): ?SellerDocument
    {
        return $this->kyc($accountId)->where('type', $type->value)->latest('id')->first();
    }

    public function lockKyc(int $accountId, SellerDocumentType $type): Collection
    {
        SellerAccount::query()->whereKey($accountId)->lockForUpdate()->firstOrFail();

        return $this->kyc($accountId)->where('type', $type->value)->latest('id')->get();
    }

    /** @return Builder<SellerDocument> */
    private function kyc(int $accountId): Builder
    {
        return SellerDocument::query()->where('seller_account_id', $accountId)->whereNull('seller_id');
    }
}
