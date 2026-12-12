<?php

declare(strict_types=1);

namespace Modules\Seller\Account;

use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Support\KycRequirement;
use Illuminate\Support\Collection;

/**
 * What the seller still owes ZooneOne, as one row per document type.
 *
 * The screen asks this rather than assembling it, so "which papers exist" and
 * "which are still missing" are answered the same way on the KYC screen, the
 * approval-status page and the dashboard reminder.
 *
 * One row per type, newest upload wins: StoreSellerDocumentAction already
 * discards the paper it replaces, so a second row for a type only ever exists
 * when an admin has verified one and the seller is looking at the other.
 */
final class KycChecklist
{
    public function __construct(private readonly KycRequirement $requirement) {}

    /**
     * @return list<array{type: SellerDocumentType, document: ?SellerDocument}>
     */
    public function for(Seller|SellerAccount $seller): array
    {
        $uploads = $this->uploads($seller);

        return array_map(
            fn (SellerDocumentType $type): array => [
                'type' => $type,
                'document' => $uploads->get($type->value),
            ],
            SellerDocumentType::cases(),
        );
    }

    /**
     * Each compulsory paper and where it stands: missing, uploaded but not yet
     * verified, or verified. Delegates to KycRequirement — the same rule
     * ApproveSellerAction enforces — so the seller is never told a different
     * story from the one that decides approval.
     *
     * @return list<array{type: SellerDocumentType, state: KycPaperState}>
     */
    public function requiredStates(Seller|SellerAccount $seller): array
    {
        $unmet = [];

        foreach ($this->requirement->unmet($seller) as $row) {
            $unmet[$row['type']->value] = match (true) {
                $row['rejected'] => KycPaperState::Rejected,
                $row['uploaded'] => KycPaperState::Awaiting,
                default => KycPaperState::Missing,
            };
        }

        return array_map(
            fn (SellerDocumentType $type): array => [
                'type' => $type,
                'state' => $unmet[$type->value] ?? KycPaperState::Verified,
            ],
            $this->requirement->requiredFor($seller),
        );
    }

    /** @return Collection<string, SellerDocument> keyed by type value */
    private function uploads(Seller|SellerAccount $seller): Collection
    {
        return $seller->documents()
            ->orderBy('id')
            ->get()
            ->keyBy(fn (SellerDocument $document) => $document->type->value);
    }
}
