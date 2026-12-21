<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\Approval\Data\SavedChange;
use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The one way a seller's screen or file saves a variation. On a product not
 * approved yet it is written at once: customers see neither, and the admin
 * reviews both together. On an approved product StageVariantAction decides
 * what is live now and what waits.
 */
final class SaveOwnVariantAction
{
    public function __construct(
        private readonly SaveItemVariantAction $variants,
        private readonly SaveItemPhotosAction $photos,
        private readonly StageVariantAction $stage,
        private readonly ProductApprovalRepositoryContract $approvals,
    ) {}

    /**
     * @param  Item|null  $variant  an existing variation, or null for a new one
     * @param  string|null  $key  a new variation that already waits for approval
     * @param  list<string|UploadedFile|ItemPhotoReplacement>|null  $photos  null leaves them as they are
     * @param  bool  $fromFile  an import only adds to a change already waiting
     */
    public function handle(
        int $productId,
        int $sellerId,
        VariantData $data,
        ?Item $variant = null,
        ?string $key = null,
        ?array $photos = null,
        bool $fromFile = false,
    ): ?SavedChange {
        return DB::transaction(function () use ($productId, $sellerId, $data, $variant, $key, $photos, $fromFile): ?SavedChange {
            $product = $this->approvals->lock($productId, $sellerId);

            if ($product === null) {
                throw new InvalidArgumentException('That product is no longer in your catalog.');
            }

            if ($product->isApprovedProduct()) {
                return $this->stage->handle($product, $data, $variant, $key, $photos, $fromFile);
            }

            $saved = $this->variants->handle($product, $data, $variant);

            if ($photos !== null && $product->isVariable()) {
                $this->photos->handle($saved, $photos);
            }

            return null;
        });
    }
}
