<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\Approval\Data\SavedChange;
use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Catalog\SyncItemVariantsAction;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ApprovalRules;
use App\Support\Approval\ProductContents;
use App\Support\Approval\ProposedChange;
use App\Support\Approval\ProposedProduct;
use App\Support\Approval\ProposedVariants;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * A variation of an approved product. An existing one: its prices and stock
 * change at once, its options or name, SKU and photos wait. A new one waits
 * whole, its price included. Called by SaveOwnVariantAction, which holds the
 * product's row.
 */
final class StageVariantAction
{
    public function __construct(
        private readonly SaveItemVariantAction $variants,
        private readonly StoreItemPhotosAction $files,
        private readonly SyncItemVariantsAction $sync,
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly WriteItemChangeAction $write,
    ) {}

    /** @param  list<string|UploadedFile|ItemPhotoReplacement>|null  $photos */
    public function handle(Item $live, VariantData $data, ?Item $variant, ?string $key, ?array $photos, bool $fromFile): SavedChange
    {
        $change = $this->approvals->changeOf((int) $live->id)?->change() ?? new ProposedChange;
        $shown = ProposedProduct::of($live, $change);

        if ($variant === null) {
            // A sheet sent twice corrects the waiting size instead of adding it again.
            $key ??= $fromFile ? ProposedVariants::keyOfLabel($change, $data->label) : null;

            return new SavedChange(false, $this->write->handle($live, $this->withNew($live, $shown, $change, $data, $key, $photos)));
        }

        $label = $this->variants->checkedLabel($shown, $data, $variant);
        ProposedVariants::assertFree($change, $shown->isVariable(), $data, $label, exceptId: (int) $variant->id);

        $parts = $this->differences($shown, $variant, $data, $label);
        $waiting = $change->variants[(int) $variant->id] ?? [];

        if ($photos === null) {
            $parts += array_intersect_key($waiting, ['photos' => true]);
        } elseif (($paths = $this->newPhotoOrder($live, $variant, $waiting['photos'] ?? [], $photos)) !== null) {
            $parts['photos'] = $paths;
        }

        if ($fromFile) {
            $parts += $waiting;
        }

        $appliedNow = $this->applyNow($live, $variant, $data);
        $variants = $change->variants;
        unset($variants[(int) $variant->id]);
        $change = $change->with(['variants' => $parts === [] ? $variants : $variants + [(int) $variant->id => $parts]]);

        return new SavedChange($appliedNow, $this->write->handle($live, $change));
    }

    /** @return array{label?: string, options?: array<int, int>, sku?: ?string} */
    private function differences(Item $shown, Item $variant, VariantData $data, string $label): array
    {
        $parts = [];

        if ($shown->isVariable()) {
            $options = ProductContents::sortedOptions($data->options);
            if ($options !== ProductContents::options($variant)) {
                $parts = ['label' => $label, 'options' => $options];
            }
        } elseif (ApprovalRules::differs('unit_label', $variant->unit_label, $label)) {
            $parts = ['label' => $label];
        }

        if (ApprovalRules::differs('sku', $variant->sku, $data->sku)) {
            $parts['sku'] = $data->sku;
        }

        return $parts;
    }

    /** What customers pay and how many are left, written to the live variation. */
    private function applyNow(Item $live, Item $variant, VariantData $data): bool
    {
        $changed = array_filter([
            'price_paise' => $data->price->toPaise(),
            'compare_at_price_paise' => $data->originalPrice?->toPaise(),
            'stock_qty' => $data->stockQty ?? $variant->stock_qty,
            'is_in_stock' => $data->isInStock,
        ], fn (mixed $value, string $column): bool => ApprovalRules::differs($column, $variant->getAttribute($column), $value), ARRAY_FILTER_USE_BOTH);

        if ($changed === []) {
            return false;
        }

        $variant->update($changed);
        // A Variable product is listed at its cheapest variation.
        $this->sync->handle($live->refresh());

        return true;
    }

    /** @param  list<string|UploadedFile|ItemPhotoReplacement>|null  $photos */
    private function withNew(Item $live, Item $shown, ProposedChange $change, VariantData $data, ?string $key, ?array $photos): ProposedChange
    {
        $entry = $key === null ? null : $change->newVariant($key);

        if ($key !== null && $entry === null) {
            throw new InvalidArgumentException('That variation is not waiting any more. Reload the page to see how it stands.');
        }

        if ($entry === null && count($change->newVariants) >= ProposedVariants::MAX_NEW) {
            throw new InvalidArgumentException('At most '.ProposedVariants::MAX_NEW.' new variations can wait for approval at a time.');
        }

        $label = $this->variants->checkedLabel($shown, $data);
        ProposedVariants::assertFree($change, $shown->isVariable(), $data, $label, exceptKey: $key);

        $known = $entry['photos'] ?? [];

        return ProposedVariants::put($change, [
            'key' => $key ?? ProposedVariants::freeKey($change),
            'label' => $label,
            'options' => $shown->isVariable() ? ProductContents::sortedOptions($data->options) : [],
            'price_paise' => $data->price->toPaise(),
            'compare_at_price_paise' => $data->originalPrice?->toPaise(),
            'sku' => $data->sku,
            'stock_qty' => $data->stockQty,
            'is_in_stock' => $data->isInStock,
            'photos' => $photos === null ? $known : $this->files->handle((int) $live->seller_id, $live->kind, $photos, $known),
        ]);
    }

    /**
     * @param  list<string>  $waiting
     * @param  list<string|UploadedFile|ItemPhotoReplacement>  $photos
     * @return list<string>|null
     */
    private function newPhotoOrder(Item $live, Item $variant, array $waiting, array $photos): ?array
    {
        $shown = ProductContents::photos($variant);
        $paths = $this->files->handle((int) $live->seller_id, $live->kind, $photos, [...$shown, ...$waiting]);

        return $paths === $shown ? null : $paths;
    }
}
