<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\Approval\Data\ProductParts;
use App\Actions\Catalog\Approval\Data\SavedChange;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ApprovalRules;
use App\Support\Approval\ProductContents;
use App\Support\Approval\ProposedChange;
use App\Support\Approval\ProposedProduct;
use App\Support\ItemFiling;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A seller's save of a product customers already see. Price, stock and the
 * other columns of ApprovalRules::AT_ONCE are written now; everything else
 * that really differs waits for ZooneOne, and the live product stays as it is.
 *
 * The caller holds the product's row (ProductApprovalRepository::lock).
 */
final class SaveApprovedProductAction
{
    public function __construct(
        private readonly UpsertItemAction $products,
        private readonly SaveItemAttributeValuesAction $attributes,
        private readonly StoreItemPhotosAction $files,
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly WriteItemChangeAction $write,
    ) {}

    /** @param  ProductParts|null  $parts  null for an import, which only adds to a change already waiting */
    public function handle(Item $live, ItemData $data, ?ProductParts $parts = null): SavedChange
    {
        if (! $live->isApprovedProduct() || $data->sellerId !== (int) $live->seller_id) {
            throw new InvalidArgumentException('Only an approved product of this store is saved this way.');
        }

        return DB::transaction(function () use ($live, $data, $parts): SavedChange {
            $before = $this->approvals->changeOf((int) $live->id)?->change() ?? new ProposedChange;
            $split = ApprovalRules::split($live, $this->products->attributesFor($data, $live));

            $change = $before->with([
                'fields' => $parts === null ? [...$before->fields, ...$split['waits']] : $split['waits'],
            ]);
            $this->assertWaitingVariationsStillFit($live, $before, $change);

            if ($parts !== null) {
                $change = $change->with([
                    ...$this->attributePart(ProposedProduct::of($live, $change), $live, $parts),
                    'photos' => $this->photoPart($live, $before, $parts),
                ]);
            }

            if ($split['now'] !== []) {
                $live->update($split['now']);
            }

            // Linking the same text to a unit is nothing to tell the seller about.
            $appliedNow = array_diff_key($split['now'], array_flip(ApprovalRules::UNIT)) !== [];

            return new SavedChange($appliedNow, $this->write->handle($live, $change));
        });
    }

    /** @return array{attributes: array<int, mixed>|null, removeStale: bool} */
    private function attributePart(Item $shown, Item $live, ProductParts $parts): array
    {
        // Checked against the subcategory and type the product would have.
        $applying = $this->attributes->check($shown, $parts->attributes, $parts->removeStale)->pluck('id')->flip()->all();
        $wanted = ProductContents::attributes(array_intersect_key($parts->attributes, $applying));
        $same = $wanted === ProductContents::attributes($this->attributes->formValues($live));

        return ['attributes' => $same ? null : $wanted, 'removeStale' => ! $same && $parts->removeStale];
    }

    /** @return list<string>|null the new order when it differs from what customers see */
    private function photoPart(Item $live, ProposedChange $before, ProductParts $parts): ?array
    {
        $shown = ProductContents::photos($live);
        $paths = $this->files->handle((int) $live->seller_id, $live->kind, $parts->photos, [...$shown, ...($before->photos ?? [])]);

        return $paths === $shown ? null : $paths;
    }

    /** Waiting variations use the options of the subcategory they were made for. */
    private function assertWaitingVariationsStillFit(Item $live, ProposedChange $before, ProposedChange $change): void
    {
        if ($before->newVariants === []) {
            return;
        }

        $was = ProposedProduct::of($live, $before);
        $now = ProposedProduct::of($live, $change);
        $moved = (int) $was->category_id !== (int) $now->category_id;

        if ($was->isVariable() !== $now->isVariable() || ($now->isVariable() && $moved) || ! ItemFiling::hasSubcategory((int) $now->category_id)) {
            throw new InvalidArgumentException('Remove the variations that wait for approval first: they use the options of its current type and subcategory.');
        }
    }
}
