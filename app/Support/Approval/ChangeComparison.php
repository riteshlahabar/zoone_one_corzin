<?php

declare(strict_types=1);

namespace App\Support\Approval;

use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Enums\AttributeInputType;
use App\Enums\FoodType;
use App\Enums\ProductType;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\GstRate;
use App\Models\Item;
use App\Support\ItemPhotoUrl;
use App\Support\Money;
use App\Support\SpecificationText;

/**
 * A waiting change in words, only what differs: what customers see now beside
 * what the seller proposes. Every value is plain text to be escaped, except a
 * row marked html, which SpecificationText has cleaned. Ids inside the change
 * are only looked up for their names.
 */
final class ChangeComparison
{
    /** A Variable product has these on its variations, so its own row says nothing. */
    private const NOT_ON_VARIABLE = [...ApprovalRules::SELLING, 'unit_label', 'sku'];

    public function __construct(private readonly SaveItemAttributeValuesAction $attributes) {}

    /** @return list<array{label: string, old: string, new: string, html: bool}> */
    public function fields(Item $live, ProposedChange $change): array
    {
        $variable = ProposedProduct::of($live, $change)->isVariable();
        $rows = [];

        foreach (ApprovalRules::LABELS as $column => $label) {
            if (! array_key_exists($column, $change->fields) || ($variable && in_array($column, self::NOT_ON_VARIABLE, true))) {
                continue;
            }

            $rows[] = [
                'label' => $label,
                'old' => $this->text($column, ApprovalRules::plain($column, $live->getAttribute($column))),
                'new' => $this->text($column, $change->fields[$column]),
                'html' => $column === 'specifications',
            ];
        }

        return $rows;
    }

    /** @return list<array{label: string, old: string, new: string, html: bool}> the subcategory's attributes that differ */
    public function attributes(Item $live, ProposedChange $change): array
    {
        if ($change->attributes === null) {
            return [];
        }

        $old = $this->attributes->formValues($live);
        $new = $change->attributes;

        return CatalogAttribute::query()->with('options')->whereIn('id', array_keys($old + $new))
            ->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn (CatalogAttribute $attribute): array => $this->row(
                (string) $attribute->name,
                $this->attributeText($attribute, $old[(int) $attribute->id] ?? ''),
                $this->attributeText($attribute, $new[(int) $attribute->id] ?? ''),
            ))
            ->filter(fn (array $row): bool => $row['old'] !== $row['new'])
            ->values()->all();
    }

    /** @return array{old: list<string>, new: list<string>}|null addresses to show, cover first */
    public function photos(Item $live, ProposedChange $change): ?array
    {
        return $change->photos === null ? null
            : ['old' => $this->urls(ProductContents::photos($live)), 'new' => $this->urls($change->photos)];
    }

    /** @return list<array{name: string, isNew: bool, rows: list<array{label: string, old: string, new: string, html: bool}>, photos: array{old: list<string>, new: list<string>}|null}> */
    public function variations(Item $live, ProposedChange $change): array
    {
        $variants = $change->variants === [] ? collect() : $live->variants()->with('images')->get()->keyBy('id');
        $list = [];

        foreach ($change->variants as $id => $parts) {
            $variant = $variants->get($id);
            $list[] = [
                'name' => (string) ($variant?->unit_label ?? 'A variation that no longer exists'),
                'isNew' => false,
                'rows' => [
                    ...(isset($parts['label']) ? [$this->row('Variation', (string) $variant?->unit_label, $parts['label'])] : []),
                    ...(array_key_exists('sku', $parts) ? [$this->row('SKU', (string) $variant?->sku, (string) $parts['sku'])] : []),
                ],
                'photos' => ! isset($parts['photos']) ? null : [
                    'old' => $variant === null ? [] : $this->urls([$variant->image_path, ...$variant->images->pluck('path')->all()]),
                    'new' => $this->urls($parts['photos']),
                ],
            ];
        }

        foreach ($change->newVariants as $entry) {
            $list[] = [
                'name' => $entry['label'],
                'isNew' => true,
                'rows' => array_values(array_filter([
                    $this->row('Selling price', '', $this->text('price_paise', $entry['price_paise'])),
                    $entry['compare_at_price_paise'] === null ? null : $this->row('Original price (MRP)', '', $this->text('price_paise', $entry['compare_at_price_paise'])),
                    $entry['sku'] === null ? null : $this->row('SKU', '', $entry['sku']),
                    $entry['stock_qty'] === null ? null : $this->row('Stock', '', (string) $entry['stock_qty']),
                    $this->row('In stock', '', $entry['is_in_stock'] ? 'Yes' : 'No'),
                ])),
                'photos' => $entry['photos'] === [] ? null : ['old' => [], 'new' => $this->urls($entry['photos'])],
            ];
        }

        return $list;
    }

    /** @return list<string> the names of what changed, for one line */
    public function labels(Item $live, ProposedChange $change): array
    {
        return array_values(array_filter([
            ...array_column($this->fields($live, $change), 'label'),
            $change->attributes === null ? null : 'Specifications',
            $change->photos === null ? null : 'Photos',
            $change->variants === [] ? null : count($change->variants).' '.str('variation')->plural(count($change->variants)).' changed',
            $change->newVariants === [] ? null : count($change->newVariants).' new '.str('variation')->plural(count($change->newVariants)),
        ]));
    }

    /** @return array{label: string, old: string, new: string, html: bool} */
    private function row(string $label, string $old, string $new): array
    {
        return ['label' => $label, 'old' => $old, 'new' => $new, 'html' => false];
    }

    private function text(string $column, mixed $value): string
    {
        if ($column === 'specifications') {
            return SpecificationText::fromInput(SpecificationText::forEditor(is_array($value) ? $value : null))['html'] ?? '';
        }

        if ($value === null || $value === '' || is_array($value)) {
            return $column === 'gst_rate_id' ? 'Category default' : '';
        }

        return match ($column) {
            'category_id' => $this->filedIn((int) $value),
            'gst_rate_id' => (string) GstRate::query()->whereKey((int) $value)->value('name'),
            'product_type' => ProductType::tryFrom((string) $value)?->label() ?? '',
            'food_type' => FoodType::tryFrom((string) $value)?->label() ?? '',
            'price_paise', 'compare_at_price_paise' => Money::fromPaise((int) $value)->format(),
            'is_in_stock' => $value ? 'Yes' : 'No',
            default => (string) $value,
        };
    }

    /** The subcategory, or that there is none and which category the product is listed under. */
    private function filedIn(int $categoryId): string
    {
        $category = Category::query()->find($categoryId, ['id', 'name', 'parent_id']);

        return $category !== null && $category->parent_id === null
            ? "No subcategory (listed under {$category->name})"
            : (string) $category?->name;
    }

    private function attributeText(CatalogAttribute $attribute, mixed $value): string
    {
        return match ($attribute->input_type) {
            AttributeInputType::Dropdown, AttributeInputType::MultiSelect => $attribute->options
                ->whereIn('id', array_map('intval', (array) $value))->pluck('value')->implode(', '),
            AttributeInputType::YesNo => $value === 'yes' ? 'Yes' : ($value === 'no' ? 'No' : ''),
            default => is_scalar($value) ? trim((string) $value) : '',
        };
    }

    /**
     * @param  array<int, string|null>  $paths
     * @return list<string>
     */
    private function urls(array $paths): array
    {
        return array_values(array_unique(array_filter(array_map(ItemPhotoUrl::for(...), $paths))));
    }
}
