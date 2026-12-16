<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use Illuminate\Database\Eloquent\Builder;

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
    /** @param  Seller|SellerAccount  $seller  a store reads its account's documents */
    public function unmet(Seller|SellerAccount $seller): array
    {
        $documents = $seller->documents()->orderBy('id')->get(['id', 'type', 'verified_at', 'rejected_at']);

        $unmet = [];

        foreach ($this->requiredFor($seller) as $type) {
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

    /**
     * The papers this store must have verified. A store approved before the
     * back sides became required (kyc_back_sides_waived, set once by
     * migration) keeps trading on the front sides alone.
     *
     * @return list<SellerDocumentType>
     */
    public function requiredFor(Seller|SellerAccount $seller): array
    {
        if (! $seller->kyc_back_sides_waived) {
            return SellerDocumentType::required();
        }

        return array_values(array_filter(
            SellerDocumentType::required(),
            fn (SellerDocumentType $type): bool => ! $type->isBackSide(),
        ));
    }

    /**
     * The same rule as a query constraint on sellers, for the storefront's
     * `trading` scope: every required paper verified, back sides excused
     * for grandfathered stores.
     *
     * @param  Builder<Seller>  $sellers
     */
    public function constrainToMet(Builder $sellers): void
    {
        foreach (SellerDocumentType::required() as $type) {
            $verified = fn (Builder $doc) => $doc->where('type', $type->value)->whereNotNull('verified_at');

            if ($type->isBackSide()) {
                $sellers->where(fn (Builder $q) => $q
                    ->whereHas('account', fn (Builder $account) => $account->where('kyc_back_sides_waived', true))
                    ->orWhereHas('documents', $verified));

                continue;
            }

            $sellers->whereHas('documents', $verified);
        }
    }

    /**
     * Would the account's stores stop selling if this paper were edited or
     * deleted now? True for a verified compulsory paper of an approved
     * account: the trading rule needs it verified, so the seller is told
     * before confirming.
     */
    public function tradingRestsOn(SellerAccount $account, SellerDocument $document): bool
    {
        return $account->isApproved()
            && $document->isVerified()
            && in_array($document->type, $this->requiredFor($account), true);
    }

    public function isMet(Seller|SellerAccount $seller): bool
    {
        return $this->unmet($seller) === [];
    }

    /**
     * May this store trade right now? Approved by an admin AND every
     * compulsory paper verified — a store approved before KYC became
     * compulsory stops trading until its papers are verified.
     */
    /** The store may run in the seller panel: approved itself, its account approved, KYC complete. */
    public function allowsTrading(Seller $seller): bool
    {
        return $seller->status->canTrade()
            && ($seller->account?->isApproved() ?? false)
            && $this->isMet($seller);
    }

    /** Customers may buy from it: it may trade and the seller has published it. */
    public function allowsSelling(Seller $seller): bool
    {
        return $seller->is_published && $this->allowsTrading($seller);
    }
}
