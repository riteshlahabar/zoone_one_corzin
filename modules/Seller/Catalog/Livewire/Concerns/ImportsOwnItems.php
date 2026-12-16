<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\BusinessType;
use App\Enums\FoodType;
use App\Enums\ItemKind;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Import\ImportRefusal;
use App\Models\CartLine;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ItemVariantRepositoryContract;
use Closure;
use RuntimeException;
use Throwable;

/**
 * The seller's own catalog import — a price sheet or a new shelf as a file.
 *
 * It is a near-twin of the admin import on menu 5 with one deliberate
 * difference, and that difference is the whole point: **there is no
 * seller_slug column.** The store is the signed-in one, read off the session,
 * so a seller cannot write a row into another store's catalog by naming it in
 * a file. The admin version keeps the column because reaching every store is
 * exactly its job.
 *
 * A row whose slug already exists in this store updates it, so re-uploading a
 * corrected price sheet is an update rather than a unique-index failure.
 * A fresh row goes live at once, like one saved from the form; a row
 * ZooneOne has taken down stays down.
 *
 * `subcategory` is the name of an admin subcategory of the store's own
 * marketplace category (ResolvesSubcategoryName; UpsertItemAction re-checks).
 */
trait ImportsOwnItems
{
    use ResolvesSubcategoryName, WithCrudImport;

    /** The expected header, in order. Deliberately without seller_slug. */
    public const IMPORT_COLUMNS = [
        'subcategory', 'name', 'slug', 'sku', 'unit_label', 'price_rupees', 'is_in_stock', 'stock_qty', 'variant_of',
        'purchase_rupees', 'hsn_code', 'max_per_order', 'food_type',
    ];

    /** A Food store's import refuses a value in these, so it does not ask for them. */
    private const NOT_FOR_FOOD = ['sku', 'stock_qty'];

    /** Product-row extras; a blank cell leaves the stored value alone. */
    private const EXTRA_COLUMNS = ['purchase_rupees', 'hsn_code', 'max_per_order', 'food_type'];

    /** Paise are an unsignedInteger, so a larger rupee amount cannot be stored. */
    private const MAX_RUPEES = 42949672;

    protected function importRules(): array
    {
        return [
            // A variant row takes its name and subcategory from its product.
            'subcategory' => ['required_without:variant_of', 'nullable', 'string', 'max:120'],
            'name' => ['required_without:variant_of', 'nullable', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash'],
            'sku' => ['nullable', 'string', 'max:60'],
            'unit_label' => ['required', 'string', 'max:40'],
            'price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'is_in_stock' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
            'stock_qty' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variant_of' => ['nullable', 'string', 'max:160', 'alpha_dash'],
            'purchase_rupees' => ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'hsn_code' => ['nullable', 'regex:/^\d{4,8}$/'],
            'max_per_order' => ['nullable', 'integer', 'min:1', 'max:'.CartLine::MAX_QUANTITY],
            'food_type' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (FoodType::fromInput((string) $value) === null) {
                    $fail('The food type must be Veg, Non-veg, Egg or Not applicable.');
                }
            }],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'subcategory.required_without' => 'Every product row needs a subcategory: the name of a subcategory of your category (a variant row may leave it blank).',
            'name.required_without' => 'Every product row needs a name (a variant row may leave it blank).',
            'variant_of.alpha_dash' => '"Variant of" must be the slug of one of your products, such as green-capsicum.',
            'slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'unit_label.required' => 'Give the selling unit, such as "1 kg" or "500 ml".',
            'price_rupees.required' => 'Every row needs a price in rupees.',
            'price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'price_rupees.max' => 'That price is too high.',
            'stock_qty.integer' => 'The stock quantity must be a whole number, such as 25.',
            'stock_qty.min' => 'The stock quantity cannot be negative.',
            'purchase_rupees.numeric' => 'The purchase price must be a number, such as 180 or 180.50.',
            'purchase_rupees.min' => 'The purchase price cannot be negative.',
            'hsn_code.regex' => 'The HSN code must be 4 to 8 digits, such as 0402.',
            'max_per_order.integer' => 'The maximum per order must be a whole number, such as 5.',
            'max_per_order.min' => 'The maximum per order must be at least 1, or blank for no limit.',
            'max_per_order.max' => 'The maximum per order cannot exceed '.CartLine::MAX_QUANTITY.'.',
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $action = app(UpsertItemAction::class);
        $publish = app(PublishOwnItemAction::class);
        $items = app(ItemRepositoryContract::class);

        $store = $this->store();
        $sellerId = (int) $store->id;

        $written = 0;

        foreach ($rows as $index => $row) {
            try {
                if (trim((string) ($row['variant_of'] ?? '')) !== '') {
                    $this->importVariantRow($row, $sellerId);
                    $written++;

                    continue;
                }

                $data = ItemData::fromArray([
                    // Never from the file. This is the line that makes the
                    // import safe, so it stays in one place.
                    'seller_id' => $sellerId,
                    // The sheet carries product columns only; services are
                    // added on their own form. A Services store is refused
                    // by UpsertItemAction.
                    'kind' => ItemKind::Product,
                    'category_id' => $this->subcategoryIdForName((string) $row['subcategory']),
                    'name' => $row['name'],
                    'slug' => $row['slug'] ?? '',
                    'sku' => $row['sku'] ?? null,
                    'unit_label' => $row['unit_label'],
                    'price_rupees' => $row['price_rupees'],
                    'is_in_stock' => $this->truthy($row['is_in_stock'] ?? '1'),
                    // A blank cell leaves the current count alone.
                    ...(trim((string) ($row['stock_qty'] ?? '')) === ''
                        ? []
                        : ['stock_qty' => $row['stock_qty']]),
                    ...array_filter(
                        array_intersect_key($row, array_flip(self::EXTRA_COLUMNS)),
                        fn (mixed $cell): bool => trim((string) $cell) !== '',
                    ),
                ]);

                $existing = $items->findBySlug($sellerId, $data->slug);

                if ($existing !== null && $existing->kind !== ItemKind::Product) {
                    throw new RuntimeException("\"{$data->slug}\" is one of your services; edit it from its service screen.");
                }

                // A variable product's price and stock live on its variations (point 19).
                if ($existing !== null && $existing->isVariable()) {
                    throw new RuntimeException("\"{$data->slug}\" is a variable product; change its variations on its edit screen.");
                }

                $publish->handle($action->handle($data, $existing), auth()->user());
            } catch (Throwable $e) {
                // Named by line, since the whole file is rolled back on one bad row.
                throw ImportRefusal::atRow($index, $e);
            }

            $written++;
        }

        return $written;
    }

    /**
     * A row with variant_of is another size or pack of one of this store's
     * products (earlier rows of the same file count). It is matched to an
     * existing variant by its unit_label, so a re-uploaded sheet updates
     * rather than duplicates. A blank stock_qty keeps the current count.
     *
     * @param  array<string, mixed>  $row
     */
    private function importVariantRow(array $row, int $sellerId): void
    {
        $slug = trim((string) $row['variant_of']);
        // findBySlug is scoped to this store, so another store's product
        // cannot be named here.
        $product = app(ItemRepositoryContract::class)->findBySlug($sellerId, $slug);

        // A service's packages are added from its own screen, never as variants.
        if ($product === null || $product->parent_item_id !== null || $product->kind !== ItemKind::Product) {
            throw new RuntimeException("Variant of \"{$slug}\" is not one of your products.");
        }

        if ($product->isVariable()) {
            throw new RuntimeException("Variant of \"{$slug}\" is a variable product; add its variations on its edit screen.");
        }

        $existing = app(ItemVariantRepositoryContract::class)->findByLabel($product, (string) $row['unit_label']);
        $stock = trim((string) ($row['stock_qty'] ?? ''));

        app(SaveItemVariantAction::class)->handle($product, VariantData::fromArray([
            'label' => $row['unit_label'],
            'price_rupees' => $row['price_rupees'],
            'sku' => $row['sku'] ?? null,
            // A food portion has no stock count (decision #51): blank stays blank.
            'stock_qty' => $stock !== '' ? (int) $stock
                : ($product->businessType() === BusinessType::Food ? '' : (int) ($existing?->stock_qty ?? 0)),
            'is_in_stock' => $this->truthy($row['is_in_stock'] ?? '1'),
        ]), $existing);
    }

    /**
     * The columns asked for, then those only read when an older file has them.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function itemImportColumns(): array
    {
        return $this->foodStore()
            ? [array_values(array_diff(self::IMPORT_COLUMNS, self::NOT_FOR_FOOD)), self::NOT_FOR_FOOD]
            : [self::IMPORT_COLUMNS, []];
    }

    private function foodStore(): bool
    {
        return $this->store()->loadMissing('category.parent')->businessType() === BusinessType::Food;
    }

    /**
     * "Download sample": a product and one more size of it as a variant row.
     *
     * @return list<array<string, string>>
     */
    private function ownItemSample(): array
    {
        $subcategory = $this->sampleSubcategoryName('Fruits');

        if ($this->foodStore()) {
            return [
                ['subcategory' => $subcategory, 'name' => 'Paneer Tikka', 'slug' => 'paneer-tikka',
                    'unit_label' => 'Half', 'price_rupees' => '180.00', 'is_in_stock' => 'yes',
                    'purchase_rupees' => '', 'hsn_code' => '', 'max_per_order' => '5', 'food_type' => 'veg'],
                ['name' => '', 'unit_label' => 'Full', 'price_rupees' => '320', 'is_in_stock' => 'yes',
                    'variant_of' => 'paneer-tikka'],
            ];
        }

        return [
            ['subcategory' => $subcategory, 'name' => 'Alphonso Mango', 'slug' => 'alphonso-mango', 'sku' => 'MANGO-1KG',
                'unit_label' => '1 kg', 'price_rupees' => '349.00', 'is_in_stock' => 'yes', 'stock_qty' => '40',
                'purchase_rupees' => '280', 'hsn_code' => '0804', 'max_per_order' => '5', 'food_type' => 'veg'],
            ['name' => '', 'sku' => 'MANGO-2KG', 'unit_label' => '2 kg', 'price_rupees' => '679', 'is_in_stock' => 'yes',
                'stock_qty' => '20', 'variant_of' => 'alphonso-mango'],
        ];
    }

    /** @var array<string, string> */
    private const SAMPLE_NOTES = [
        'subcategory' => 'Name of a subcategory of your marketplace category (ask ZooneOne to add one). Blank on a variant row.',
        'slug' => 'An existing slug updates that product; blank makes one from the name.',
        'variant_of' => 'Slug of one of your products (earlier rows count) to add this row as another size or pack.',
        'hsn_code' => '4 to 8 digits, e.g. 0804 (keep the leading zero).',
        'food_type' => 'Veg, Non-veg, Egg or Not applicable.',
    ];

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true'], true);
    }
}
