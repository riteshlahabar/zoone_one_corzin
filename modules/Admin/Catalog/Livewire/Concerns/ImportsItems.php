<?php

declare(strict_types=1);

namespace Modules\Admin\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\UpsertItemAction;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Models\Category;
use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use RuntimeException;
use Throwable;

/**
 * The catalog import on menu 5. Stores and categories are named by slug in the
 * file, never by id, so a file written by hand is readable and portable.
 *
 * A row whose slug already exists in that store updates it, so re-uploading a
 * corrected price sheet is an update rather than a unique-index failure.
 * Nothing imported ever changes a moderation status: a published item stays
 * published, and a fresh row arrives as a Draft.
 */
trait ImportsItems
{
    use WithCrudImport;

    /** The expected header, in order. */
    public const IMPORT_COLUMNS = [
        'seller_slug', 'category_slug', 'name', 'slug',
        'sku', 'unit_label', 'price_rupees', 'is_in_stock',
    ];

    /** Paise are an unsignedInteger, so a rupee amount cannot pass this. */
    private const MAX_RUPEES = 42949672;

    protected function importRules(): array
    {
        return [
            'seller_slug' => ['required', 'string', 'exists:sellers,slug'],
            'category_slug' => ['required', 'string', 'exists:categories,slug'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash'],
            'sku' => ['nullable', 'string', 'max:60'],
            'unit_label' => ['required', 'string', 'max:40'],
            'price_rupees' => ['required', 'numeric', 'min:0', 'max:'.self::MAX_RUPEES],
            'is_in_stock' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'seller_slug.required' => 'Every row needs a seller_slug.',
            'seller_slug.exists' => 'No store has this slug. Approve the seller first.',
            'category_slug.required' => 'Every row needs a category_slug.',
            'category_slug.exists' => 'No category has this slug. Create the category first.',
            'name.required' => 'Every row needs a name.',
            'slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'unit_label.required' => 'Give the selling unit, such as "1 kg" or "500 ml".',
            'price_rupees.required' => 'Every row needs a price in rupees.',
            'price_rupees.numeric' => 'The price must be a number, such as 249 or 249.50.',
            'price_rupees.max' => 'That price is beyond what the price column can hold.',
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $action = app(UpsertItemAction::class);
        $items = app(ItemRepositoryContract::class);
        $written = 0;

        foreach ($rows as $index => $row) {
            try {
                $seller = $this->sellerForSlug((string) $row['seller_slug']);
                $sellerId = (int) $seller->id;

                $data = ItemData::fromArray([
                    'seller_id' => $sellerId,
                    'category_id' => $this->categoryIdForSlug(
                        (string) $row['category_slug'],
                        (int) $seller->super_category_id,
                    ),
                    'name' => $row['name'],
                    'slug' => $row['slug'] ?? '',
                    'sku' => $row['sku'] ?? null,
                    'unit_label' => $row['unit_label'],
                    'price_rupees' => $row['price_rupees'],
                    'is_in_stock' => $this->truthy($row['is_in_stock'] ?? '1'),
                ]);

                $action->handle($data, $items->findBySlug($sellerId, $data->slug));
            } catch (Throwable $e) {
                // Named by line, since the whole file is rolled back on one bad row.
                // +2: the header is line 1, and spreadsheet users count from 1.
                throw new RuntimeException('Row '.($index + 2).' — '.$e->getMessage(), 0, $e);
            }

            $written++;
        }

        return $written;
    }

    private function sellerForSlug(string $slug): Seller
    {
        return Seller::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * A category slug is unique inside its vertical, not marketplace-wide, so
     * the store's own vertical is what disambiguates it. Resolving by slug alone
     * could pick a same-named category under another vertical.
     */
    private function categoryIdForSlug(string $slug, int $superCategoryId): int
    {
        $id = Category::query()
            ->where('slug', $slug)
            ->inVertical($superCategoryId)
            ->value('id');

        if ($id === null) {
            throw new RuntimeException(
                "No category \"{$slug}\" exists in this store's vertical."
            );
        }

        return (int) $id;
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true'], true);
    }
}
