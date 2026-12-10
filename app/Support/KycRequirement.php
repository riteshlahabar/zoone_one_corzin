<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SellerDocumentType;
use App\Models\Seller;

/**
 * KYC is compulsory (decided 09-12-2026): a store cannot be approved — and so
 * cannot trade — until every required paper is uploaded AND verified by an
 * admin. This class is the one place that answers "what is still owed".
 */
final class KycRequirement
{
    /**
     * Required types with no verified document, each with why it is unmet.
     *
     * `rejected` is true when the newest upload of that type was rejected.
     *
     * @return list<array{type: SellerDocumentType, uploaded: bool, rejected: bool}>
     */
    public function unmet(Seller $seller): array
    {
        $documents = $seller->documents()->orderBy('id')->get(['id', 'type', 'verified_at', 'rejected_at']);

        $unmet = [];

        foreach (SellerDocumentType::required() as $type) {
            $ofType = $documents->filter(fn ($doc) => $doc->type === $type);

            if ($ofType->contains(fn ($doc) => $doc->verified_at !== null)) {
                continue;
            }

            $unmet[] = [
                'type' => $type,
                'uploaded' => $ofType->isNotEmpty(),
                'rejected' => $ofType->last()?->isRejected() === true,
            ];
        }

        return $unmet;
    }

    public function isMet(Seller $seller): bool
    {
        return $this->unmet($seller) === [];
    }

    /**
     * May this store trade right now? Approved by an admin AND every
     * compulsory paper verified — a store approved before KYC became
     * compulsory stops trading until its papers are verified.
     */
    public function allowsTrading(Seller $seller): bool
    {
        return $seller->status->canTrade() && $this->isMet($seller);
    }
}
