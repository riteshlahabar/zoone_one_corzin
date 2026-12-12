<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\AttributeInputType;
use App\Models\AttributeOption;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\ItemAttributeValue;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Create or update a subcategory's dynamic attribute and its options
 * (points 14, 49). Guards keep listing values valid: an attribute in use keeps
 * its subcategory and input type, an option in use cannot be removed, and a
 * variation attribute used by variations stays one.
 */
final class SaveCatalogAttributeAction
{
    public const FIELD_CATEGORY = 1;

    public const FIELD_NAME = 2;

    public const FIELD_TYPE = 3;

    public const FIELD_OPTIONS = 4;

    public const FIELD_VARIATION = 5;

    /**
     * @param  array{category_id: int, name: string, input_type: AttributeInputType, is_required: bool,
     *     is_variation: bool, sort_order: int, options: list<string>}  $data
     */
    public function handle(array $data, ?CatalogAttribute $attribute = null): CatalogAttribute
    {
        $type = $data['input_type'];
        $options = $type->hasOptions() ? $this->distinct($data['options']) : [];
        // Only a dropdown can split a product into variations (one choice each).
        $isVariation = $type === AttributeInputType::Dropdown && $data['is_variation'];

        $subcategory = Category::query()->find($data['category_id']);
        if ($subcategory === null || $subcategory->parent_id === null) {
            throw new InvalidArgumentException('Choose one of the listed subcategories.', self::FIELD_CATEGORY);
        }

        $taken = CatalogAttribute::query()
            ->where('category_id', $subcategory->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
            ->when($attribute !== null, fn ($q) => $q->whereKeyNot($attribute->id))
            ->exists();
        if ($taken) {
            throw new InvalidArgumentException('This subcategory already has an attribute with this name.', self::FIELD_NAME);
        }

        if ($type->hasOptions() && $options === []) {
            throw new InvalidArgumentException('Enter at least one option, one per line.', self::FIELD_OPTIONS);
        }

        if ($attribute !== null) {
            $this->assertChangeKeepsValuesValid($attribute, (int) $subcategory->id, $type, $isVariation);
        }

        return DB::transaction(function () use ($data, $attribute, $subcategory, $type, $isVariation, $options): CatalogAttribute {
            $attribute ??= new CatalogAttribute;
            $attribute->fill([
                'category_id' => $subcategory->id,
                'name' => $data['name'],
                'input_type' => $type,
                'is_required' => $data['is_required'],
                'is_variation' => $isVariation,
                'sort_order' => $data['sort_order'],
            ])->save();

            $this->syncOptions($attribute, $options);

            return $attribute->refresh();
        });
    }

    private function assertChangeKeepsValuesValid(CatalogAttribute $attribute, int $subcategoryId, AttributeInputType $type, bool $isVariation): void
    {
        $inUse = $attribute->values()->exists();

        if ($inUse && (int) $attribute->category_id !== $subcategoryId) {
            throw new InvalidArgumentException('Listings already use this attribute, so it stays in its subcategory.', self::FIELD_CATEGORY);
        }

        if ($inUse && $attribute->input_type !== $type) {
            throw new InvalidArgumentException('Listings already use this attribute, so its input type cannot change.', self::FIELD_TYPE);
        }

        $usedByVariations = $attribute->values()->whereHas('item', fn ($q) => $q->whereNotNull('parent_item_id'))->exists();
        if ($attribute->is_variation && ! $isVariation && $usedByVariations) {
            throw new InvalidArgumentException('Product variations are built on this attribute. Remove those variations first.', self::FIELD_VARIATION);
        }
    }

    /** @param  list<string>  $options */
    private function syncOptions(CatalogAttribute $attribute, array $options): void
    {
        $existing = $attribute->options()->get()->keyBy(fn (AttributeOption $o) => mb_strtolower($o->value));
        $wanted = [];

        foreach ($options as $position => $value) {
            $key = mb_strtolower($value);
            $wanted[$key] = true;
            $option = $existing->get($key) ?? new AttributeOption(['attribute_id' => $attribute->id]);
            $option->fill(['value' => $value, 'sort_order' => $position])->save();
        }

        foreach ($existing as $key => $option) {
            if (isset($wanted[$key])) {
                continue;
            }
            $used = ItemAttributeValue::query()->where('attribute_option_id', $option->id)->count();
            if ($used > 0) {
                throw new InvalidArgumentException(
                    "Option \"{$option->value}\" is used by {$used} ".($used === 1 ? 'listing' : 'listings').', so it cannot be removed.',
                    self::FIELD_OPTIONS,
                );
            }
            $option->delete();
        }
    }

    /**
     * @param  list<string>  $options
     * @return list<string>
     */
    private function distinct(array $options): array
    {
        $out = [];
        foreach ($options as $option) {
            $option = trim($option);
            if ($option !== '' && ! isset($out[mb_strtolower($option)])) {
                $out[mb_strtolower($option)] = $option;
            }
        }

        return array_values($out);
    }
}
