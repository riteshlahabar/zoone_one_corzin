<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerAccountEvent;
use App\Models\SellerDocument;
use App\Repositories\Contracts\SellerAccountEventRepositoryContract;

/**
 * Who may work in the store screens of the seller panel. Wider than
 * KycRequirement::allowsTrading() by one case only: an approved seller who
 * edited or deleted a verified KYC paper. Their stores are hidden and take
 * nothing new until ZooneOne verifies again, but the orders, bookings, items
 * and wallet they already have stay reachable (owner's decision).
 *
 * Trading, publishing and adding stores never ask this class.
 */
final class SellerPanelAccess
{
    public const RECHECK_NOTICE = 'Your KYC papers are being checked again. Until every required paper is uploaded and verified by ZooneOne, '
        .'customers cannot see your stores or place new orders and bookings, and you cannot add or publish a store. '
        .'You can still finish the orders and bookings you already have.';

    /** The same for a staff user, who has no KYC screen. */
    public const RECHECK_STAFF_NOTICE = 'ZooneOne is checking this seller account again. Until that is done, customers cannot see the shops or place new orders and bookings. '
        .'You can still finish the orders and bookings you already have.';

    /** Labels the history was written with before a paper was renamed => its label now. */
    private const RENAMED_PAPERS = ['PAN card — front' => 'PAN card'];

    public function __construct(
        private readonly KycRequirement $kyc,
        private readonly SellerAccountEventRepositoryContract $events,
    ) {}

    /** The account's door: approved, with its KYC verified or being checked again. */
    public function allowsAccount(SellerAccount $account): bool
    {
        return $account->isApproved() && ($this->kyc->isMet($account) || $this->isRechecking($account));
    }

    /** The same for one of its stores, which must not be suspended or rejected itself. */
    public function allowsStore(Seller $store): bool
    {
        return $store->status->canTrade()
            && $store->account !== null
            && $this->allowsAccount($store->account);
    }

    /**
     * Approved, and every compulsory paper still missing its tick lost it
     * because the seller changed the paper. The account history says so; a
     * paper that was never verified, or whose tick an admin took away, does not
     * count.
     */
    public function isRechecking(SellerAccount $account): bool
    {
        if (! $account->isApproved()) {
            return false;
        }

        $unmet = $this->kyc->unmet($account);

        if ($unmet === []) {
            return false;
        }

        $changed = $this->papersChangedAfterVerification((int) $account->id);

        foreach ($unmet as $paper) {
            if (! ($changed[$paper['type']->label()] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, bool> by document label, as the history names it */
    private function papersChangedAfterVerification(int $accountId): array
    {
        $changed = [];
        $verified = [];

        foreach ($this->events->kycPaperEvents($accountId) as $event) {
            $paper = (string) ($event->meta['document'] ?? '');
            $paper = self::RENAMED_PAPERS[$paper] ?? $paper;

            if ($event->event === SellerEvent::KycDocumentVerified) {
                $verified[$paper] = true;

                continue;
            }

            $changed[$paper] = match ($event->event) {
                // The seller's own change counts when the paper was verified until then.
                SellerEvent::KycDocumentReplaced, SellerEvent::KycDocumentDeleted => $this->wasVerified($event) || ($changed[$paper] ?? false),
                // Rejecting the changed paper leaves the recheck open; rejecting a verified one ends it.
                SellerEvent::KycDocumentRejected => ! ($verified[$paper] ?? false) && ($changed[$paper] ?? false),
                default => false,
            };
            $verified[$paper] = false;
        }

        return $changed;
    }

    private function wasVerified(SellerAccountEvent $event): bool
    {
        return ($event->meta['document_status']['old'] ?? $event->meta['status_before'] ?? null) === SellerDocument::VERIFIED_LABEL;
    }
}
