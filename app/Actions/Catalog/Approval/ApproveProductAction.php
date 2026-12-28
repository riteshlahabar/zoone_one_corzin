<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\Approval\Concerns\DecidesProducts;
use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\ItemStatus;
use App\Enums\SellerEvent;
use App\Exceptions\ApprovalBlockedException;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ReviewVersion;
use App\Support\ItemFiling;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * ZooneOne approves what a product's review page showed: a new product goes
 * live with its variations, or the waiting change replaces the live values.
 * The only way a seller's product or its reviewed details reach customers.
 */
final class ApproveProductAction
{
    use ChangesItemStatus, DecidesProducts;

    public function __construct(
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly ReviewVersion $versions,
        private readonly ApplyItemChangeAction $apply,
        private readonly SyncItemVariantsAction $sync,
        private readonly RecordSellerEventAction $history,
    ) {}

    /** @throws ApprovalBlockedException */
    public function handle(int $productId, string $version, User $by): Item
    {
        $this->assertAdmin($by);

        try {
            return DB::transaction(function () use ($productId, $version, $by): Item {
                $product = $this->waitingProduct($productId, $version);
                $isChange = $product->isApprovedProduct();

                $product = $isChange ? $this->apply->handle($product) : $this->publish($product, $by);
                $this->assertCategoryLive($product);
                $product->forceFill(['approval_requested_at' => null])->save();

                $this->history->handle((int) $product->seller_id, SellerEvent::ProductApproved, $by, null, [
                    'listing' => $product->name,
                    'what' => $isChange ? 'change' : 'new product',
                ]);

                return $product;
            });
        } catch (InvalidArgumentException $e) {
            throw ApprovalBlockedException::cannotApply($e->getMessage());
        } catch (ValidationException $e) {
            throw ApprovalBlockedException::cannotApply((string) collect($e->errors())->flatten()->first());
        }
    }

    private function publish(Item $product, User $by): Item
    {
        $product = $this->applyStatus($product, ItemStatus::Published, $by, $this->reasonKept($product));

        if ($product->isVariable() && ! $product->variants()->exists()) {
            throw new InvalidArgumentException('It has no variation, so customers could not buy it.');
        }

        $this->sync->handle($product);

        return $product->refresh();
    }

    private function assertCategoryLive(Item $product): void
    {
        if (! ItemFiling::allows(Seller::query()->findOrFail($product->seller_id), (int) $product->category_id)
            || ! Category::query()->liveBranch()->whereKey($product->category_id)->exists()) {
            throw new InvalidArgumentException('Its category or subcategory is switched off or does not belong to this store any more.');
        }
    }
}
