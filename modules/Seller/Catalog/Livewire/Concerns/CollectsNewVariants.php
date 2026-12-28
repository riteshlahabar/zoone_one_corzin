<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * The variations of a new Variable product, entered on the Add item screen so
 * the product is saved with them. Each row is one combination of the
 * subcategory's variation attributes with its own price, stock, SKU and
 * photos (CollectsNewVariantPhotos). On Edit the Variations card below the
 * form does this job.
 */
trait CollectsNewVariants
{
    private const MAX_NEW_VARIANTS = 20;

    /** @var list<array{key: string, photos: list<string>, options: array<int|string, string>, compare_at_rupees: string, price_rupees: string, stock_qty: string, sku: string}> */
    public array $newVariants = [];

    public function addVariantRow(): void
    {
        if (count($this->newVariants) < self::MAX_NEW_VARIANTS) {
            $this->newVariants[] = ['key' => $this->nextVariantKey(), 'photos' => [], 'options' => [], 'compare_at_rupees' => '', 'price_rupees' => '', 'stock_qty' => '', 'sku' => ''];
        }
    }

    public function removeVariantRow(int $index): void
    {
        if (! isset($this->newVariants[$index])) {
            return;
        }

        $this->forgetVariantPhotos($this->newVariants[$index]);
        unset($this->newVariants[$index]);
        $this->newVariants = array_values($this->newVariants);
        // Field errors go by row number, which has just moved.
        $this->resetValidation();
        $this->showFailedVariantPhotos();
    }

    /** On Edit: how many variations the product has, for the pointer to its card. */
    public function existingVariantCount(): int
    {
        $product = $this->isEditing() ? $this->ownItem((int) $this->itemId) : null;

        return $product === null ? 0 : $this->variationCount($product);
    }

    /** @return Collection<int, CatalogAttribute> */
    public function variationAttributes(): Collection
    {
        $subcategoryId = (int) ($this->form['category_id'] ?? 0);

        return $subcategoryId === 0 || ! array_key_exists($subcategoryId, $this->subcategoryChoices())
            ? collect()
            : app(SaveItemAttributeValuesAction::class)->variationDefinitions($subcategoryId);
    }

    /**
     * After a subcategory change: drops chosen options the new one does not
     * have, keeping prices and stock. With none chosen the rows wait as they are.
     */
    private function keepApplicableVariationOptions(): void
    {
        if ($this->noSubcategoryChosen()) {
            return;
        }

        $applicable = array_flip($this->variationAttributes()->pluck('id')->all());

        foreach ($this->newVariants as $index => $row) {
            $this->newVariants[$index]['options'] = array_intersect_key((array) ($row['options'] ?? []), $applicable);
        }
    }

    /** @return array<string, mixed> */
    private function newVariantRules(): array
    {
        // Without a subcategory no row can be filled in: the Subcategory field says so.
        if ($this->isEditing() || ! $this->variableForm() || $this->noSubcategoryChosen()) {
            return [];
        }

        $rules = [
            'newVariants' => ['required', 'array', 'min:1', 'max:'.self::MAX_NEW_VARIANTS, $this->distinctCombinationRule()],
            'newVariants.*.compare_at_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'newVariants.*.price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES, $this->notAboveOriginalRule()],
            // A food portion is available or not: no stock count, no SKU (decision #51).
            ...($this->foodForm() ? [
                'newVariants.*.stock_qty' => ['prohibited'],
                'newVariants.*.sku' => ['prohibited'],
            ] : [
                'newVariants.*.stock_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
                'newVariants.*.sku' => ['nullable', 'string', 'max:60', 'distinct:ignore_case', $this->skuFreeRule()],
            ]),
            ...$this->variantPhotoRules(),
        ];

        $axes = $this->variationAttributes();

        // An option of another subcategory's attribute is refused, never saved.
        if ($axes->isNotEmpty()) {
            $rules['newVariants.*.options'] = ['array:'.$axes->pluck('id')->implode(',')];
        }

        foreach ($axes as $attribute) {
            $rules["newVariants.*.options.{$attribute->id}"] = ['required', Rule::in($attribute->options->pluck('id')->map(fn ($id) => (string) $id)->all())];
        }

        return $rules;
    }

    /** @return array<string, string> */
    private function newVariantMessages(): array
    {
        $messages = [
            'newVariants.required' => $this->foodForm() ? 'Add at least one portion with its price.' : 'Add at least one variation with its price and stock.',
            'newVariants.min' => $this->foodForm() ? 'Add at least one portion with its price.' : 'Add at least one variation with its price and stock.',
            'newVariants.*.compare_at_rupees.numeric' => 'The original price must be a number.',
            'newVariants.*.price_rupees.required' => 'Enter the selling price of this variation.',
            'newVariants.*.price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'newVariants.*.price_rupees.min' => 'A price cannot be negative.',
            'newVariants.*.stock_qty.required' => 'Enter the stock of this variation. Enter 0 if none.',
            'newVariants.*.stock_qty.integer' => 'The stock quantity must be a whole number.',
            'newVariants.*.stock_qty.min' => 'The stock quantity cannot be negative.',
            'newVariants.*.sku.max' => 'Keep the SKU under 60 characters.',
            'newVariants.*.sku.distinct' => 'Two variations have the same SKU.',
            'newVariants.*.options.array' => 'Choose only the listed variation options.',
            'newVariants.*.stock_qty.prohibited' => 'A food portion has no stock count.',
            'newVariants.*.sku.prohibited' => 'A food portion has no SKU.',
            ...$this->variantPhotoMessages(),
        ];

        foreach ($this->variationAttributes() as $attribute) {
            $messages["newVariants.*.options.{$attribute->id}.required"] = "Choose the {$attribute->name}.";
            $messages["newVariants.*.options.{$attribute->id}.in"] = "Choose one of the listed {$attribute->name} options.";
        }

        return $messages;
    }

    private function distinctCombinationRule(): Closure
    {
        return function (string $attribute, mixed $rows, Closure $fail): void {
            $seen = [];
            foreach ((array) $rows as $row) {
                $options = array_map('strval', (array) ($row['options'] ?? []));
                ksort($options);
                $key = json_encode($options);
                if (isset($seen[$key])) {
                    $fail('Two variations have the same options. Each combination can be added once.');

                    return;
                }
                $seen[$key] = true;
            }
        };
    }

    private function notAboveOriginalRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $row = data_get($this, str_replace('.price_rupees', '', $attribute));
            $original = trim((string) ($row['compare_at_rupees'] ?? ''));
            if ($original !== '' && is_numeric($original) && is_numeric($value) && (float) $value > (float) $original) {
                $fail('The selling price cannot be more than the original price.');
            }
        };
    }

    private function skuFreeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $sku = trim((string) $value);
            if ($sku !== '' && app(ItemRepositoryContract::class)->skuTaken($sku, (int) $this->store()->id)) {
                $fail('Another product or variation of your store already uses this SKU.');
            }
        };
    }

    private function persistNewVariants(Item $product): void
    {
        if ($this->isEditing() || ! $product->isVariable()) {
            return;
        }

        foreach ($this->newVariants as $row) {
            $variant = app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray([...$row, 'is_in_stock' => true]));
            $this->persistVariantPhotos($variant, $row);
        }

        $this->newVariants = [];
    }
}
