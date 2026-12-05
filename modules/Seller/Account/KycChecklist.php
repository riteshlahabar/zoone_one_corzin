<?php

declare(strict_types=1);

namespace Modules\Seller\Account;

use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerDocument;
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
    /**
     * @return list<array{type: SellerDocumentType, document: ?SellerDocument}>
     */
    public function for(Seller $seller): array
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
     * Required types with nothing uploaded against them. This is what holds
     * approval up, so it is phrased as the seller's to-do list, not as a count
     * of what is present.
     *
     * @return list<SellerDocumentType>
     */
    public function missingRequired(Seller $seller): array
    {
        $uploads = $this->uploads($seller);

        return array_values(array_filter(
            SellerDocumentType::required(),
            fn (SellerDocumentType $type) => $uploads->get($type->value) === null,
        ));
    }

    /** @return Collection<string, SellerDocument> keyed by type value */
    private function uploads(Seller $seller): Collection
    {
        return $seller->documents()
            ->orderBy('id')
            ->get()
            ->keyBy(fn (SellerDocument $document) => $document->type->value);
    }
}
