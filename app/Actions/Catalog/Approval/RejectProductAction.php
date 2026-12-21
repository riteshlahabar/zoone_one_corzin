<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\Approval\Concerns\DecidesProducts;
use App\Actions\Catalog\Concerns\CarriesStatusToChildren;
use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\ItemChangeStatus;
use App\Enums\ItemStatus;
use App\Enums\SellerEvent;
use App\Exceptions\ApprovalBlockedException;
use App\Models\Item;
use App\Models\User;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ReviewVersion;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ZooneOne refuses a new product, or a change to a live one, with a reason
 * its seller reads. A refused change is kept with its photos so the seller
 * can correct it; the live product is not touched.
 */
final class RejectProductAction
{
    use CarriesStatusToChildren, ChangesItemStatus, DecidesProducts;

    public const REASON_MIN = 5;

    public const REASON_MAX = 500;

    public function __construct(
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly ReviewVersion $versions,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** @throws ApprovalBlockedException */
    public function handle(int $productId, string $version, string $reason, User $by): Item
    {
        $this->assertAdmin($by);
        $reason = trim($reason);

        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > self::REASON_MAX) {
            throw new InvalidArgumentException('Give a reason of '.self::REASON_MIN.' to '.self::REASON_MAX.' characters; the seller reads it.');
        }

        return DB::transaction(function () use ($productId, $version, $reason, $by): Item {
            $product = $this->waitingProduct($productId, $version);
            $isChange = $product->isApprovedProduct();

            if ($isChange) {
                $this->approvals->changeOf($productId)?->forceFill([
                    'status' => ItemChangeStatus::Rejected->value,
                    'reason' => $reason,
                    'reviewed_by' => $by->id,
                    'reviewed_at' => IstDate::now(),
                ])->save();
            } else {
                $product = $this->applyStatus($product, ItemStatus::Rejected, $by, $reason);
                $this->carryStatusToChildren($product);
            }

            $product->forceFill(['approval_requested_at' => null])->save();

            $this->history->handle((int) $product->seller_id, SellerEvent::ProductRejected, $by, $reason, [
                'listing' => $product->name,
                'what' => $isChange ? 'change' : 'new product',
            ]);

            return $product->refresh();
        });
    }
}
