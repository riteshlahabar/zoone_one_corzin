<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\AttributeInputType;
use App\Models\CatalogAttribute;
use App\Models\Item;
use App\Models\ItemAttributeValue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stores a listing's dynamic attribute values (points 16, 50). The attributes
 * that apply are read from the database for the listing's own subcategory,
 * never from the request: anything else posted is ignored. A Variable
 * product's variation attributes are chosen per variation, not here.
 */
final class SaveItemAttributeValuesAction
{
    /** @return Collection<int, CatalogAttribute> The attributes a listing in this subcategory fills in. */
    public function definitions(int $subcategoryId, bool $variable = false): Collection
    {
        return CatalogAttribute::query()
            ->with('options')
            ->where('category_id', $subcategoryId)
            ->when($variable, fn ($q) => $q->where('is_variation', false))
            ->orderBy('sort_order')->orderBy('name')
            ->get();
    }

    /** @return Collection<int, CatalogAttribute> Dropdown attributes a variation is built from. */
    public function variationDefinitions(int $subcategoryId): Collection
    {
        return CatalogAttribute::query()
            ->with('options')
            ->where('category_id', $subcategoryId)
            ->where('is_variation', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();
    }

    /**
     * Validation rules for the given attributes, keyed "<prefix>.<id>".
     *
     * @param  Collection<int, CatalogAttribute>  $definitions
     * @return array<string, mixed>
     */
    public function rules(Collection $definitions, string $prefix = 'attrs'): array
    {
        $rules = [];
        foreach ($definitions as $attribute) {
            $key = "{$prefix}.{$attribute->id}";
            $presence = $attribute->is_required ? 'required' : 'nullable';
            $optionIds = $attribute->options->pluck('id')->map(fn ($id) => (string) $id)->all();

            $rules[$key] = match ($attribute->input_type) {
                AttributeInputType::Text => [$presence, 'string', 'max:255'],
                AttributeInputType::Textarea => [$presence, 'string', 'max:2000'],
                AttributeInputType::Number => [$presence, 'numeric', 'min:-999999999', 'max:999999999'],
                AttributeInputType::Dropdown => [$presence, Rule::in($optionIds)],
                AttributeInputType::MultiSelect => [$presence, 'array', $attribute->is_required ? 'min:1' : 'min:0'],
                AttributeInputType::YesNo => [$presence, Rule::in(['yes', 'no'])],
            };

            if ($attribute->input_type === AttributeInputType::MultiSelect) {
                $rules["{$key}.*"] = [Rule::in($optionIds)];
            }
        }

        return $rules;
    }

    /**
     * @param  Collection<int, CatalogAttribute>  $definitions
     * @return array<string, string>
     */
    public function messages(Collection $definitions, string $prefix = 'attrs'): array
    {
        $messages = [];
        foreach ($definitions as $attribute) {
            $key = "{$prefix}.{$attribute->id}";
            $name = $attribute->name;
            $choose = $attribute->input_type->hasOptions() || $attribute->input_type === AttributeInputType::YesNo;
            $messages["{$key}.required"] = $choose ? "Choose the {$name}." : "Enter the {$name}.";
            $messages["{$key}.min"] = $attribute->input_type === AttributeInputType::MultiSelect
                ? "Choose at least one {$name}." : "The {$name} is too small.";
            $messages["{$key}.in"] = "Choose one of the listed {$name} options.";
            $messages["{$key}.*.in"] = "Choose only the listed {$name} options.";
            $messages["{$key}.max"] = "The {$name} is too long.";
            $messages["{$key}.numeric"] = "The {$name} must be a number.";
            $messages["{$key}.array"] = "Choose one of the listed {$name} options.";
        }

        return $messages;
    }

    /**
     * Values for a form, keyed by attribute id: text, option id, list of
     * option ids, or yes/no.
     *
     * @return array<int, mixed>
     */
    public function formValues(Item $item): array
    {
        $values = [];
        foreach ($item->attributeValues()->with('attribute')->get() as $row) {
            $id = (int) $row->attribute_id;
            $values[$id] = match ($row->attribute?->input_type) {
                AttributeInputType::MultiSelect => [...($values[$id] ?? []), (string) $row->attribute_option_id],
                AttributeInputType::Dropdown => (string) $row->attribute_option_id,
                default => (string) $row->value,
            };
        }

        return $values;
    }

    /**
     * Names of the attributes this listing has values for that no longer
     * apply (another subcategory, or a variation attribute on a Variable product).
     *
     * @param  Collection<int, CatalogAttribute>  $definitions
     * @return list<string>
     */
    public function incompatibleNames(Item $item, Collection $definitions): array
    {
        return $item->attributeValues()
            ->whereNotIn('attribute_id', $definitions->pluck('id'))
            ->with('attribute:id,name')
            ->get()
            ->map(fn (ItemAttributeValue $row) => (string) $row->attribute?->name)
            ->unique()->values()->all();
    }

    /**
     * Validates against the listing's own subcategory and replaces its values.
     * Values that no longer apply are removed only when the seller confirmed it.
     *
     * @param  array<int|string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(Item $item, array $input, bool $removeIncompatible = false): void
    {
        $definitions = $this->check($item, $input, $removeIncompatible);

        DB::transaction(function () use ($item, $input, $definitions): void {
            $item->attributeValues()->delete();

            foreach ($definitions as $attribute) {
                foreach ($this->rowsFor($attribute, $input[$attribute->id] ?? null) as $row) {
                    $item->attributeValues()->create($row);
                }
            }
        });
    }

    /**
     * The same checks without writing anything.
     *
     * @param  array<int|string, mixed>  $input
     * @return Collection<int, CatalogAttribute> the attributes the values are for
     *
     * @throws ValidationException
     */
    public function check(Item $item, array $input, bool $removeIncompatible = false): Collection
    {
        $definitions = $this->definitions((int) $item->category_id, $item->isVariable());

        $validator = validator(['attrs' => $input], $this->rules($definitions), $this->messages($definitions));
        $validator->validate();

        $stale = $this->incompatibleNames($item, $definitions);
        if ($stale !== [] && ! $removeIncompatible) {
            throw ValidationException::withMessages([
                'removeStaleAttributes' => 'Confirm removing the details that do not apply any more: '.implode(', ', $stale).'.',
            ]);
        }

        return $definitions;
    }

    /** @return list<array<string, mixed>> */
    private function rowsFor(CatalogAttribute $attribute, mixed $value): array
    {
        $base = ['attribute_id' => $attribute->id];

        return match ($attribute->input_type) {
            AttributeInputType::MultiSelect => array_map(
                fn ($optionId) => [...$base, 'attribute_option_id' => (int) $optionId],
                array_values(array_unique(array_filter((array) $value, fn ($v) => $v !== '' && $v !== null))),
            ),
            AttributeInputType::Dropdown => $value === null || $value === '' ? [] : [[...$base, 'attribute_option_id' => (int) $value]],
            default => trim((string) $value) === '' ? [] : [[...$base, 'value' => trim((string) $value)]],
        };
    }
}
