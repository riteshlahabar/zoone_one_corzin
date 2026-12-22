<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Booking\Data\ServiceDetailsData;
use App\Actions\Booking\SaveServiceDetailsAction;
use App\Actions\Booking\SaveServicePackageAction;
use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\ItemKind;
use App\Exceptions\BookingBlockedException;
use App\Livewire\Crud\Concerns\WithRowByRowImport;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\ItemSlug;
use RuntimeException;

/**
 * The seller's own services import, the twin of ImportsOwnItems for the
 * service list. Same safety line: **no seller column** — every row is written
 * to the signed-in store. A row whose slug is already one of this store's
 * services updates it; a slug naming a product is refused. Each row goes
 * through the same Actions as the service form, so its rules hold here too.
 * Each row is saved on its own: a bad one goes into the error file.
 */
trait ImportsOwnServices
{
    use ResolvesSubcategoryName, WithRowByRowImport;

    /** The expected header, in order. Deliberately without a seller column. */
    public const IMPORT_COLUMNS = [
        'subcategory', 'name', 'slug', 'price_rupees', 'compare_at_rupees', 'duration_min_minutes',
        'duration_max_minutes', 'serves_at_customer', 'serves_at_provider', 'visit_fee_rupees', 'is_in_stock',
    ];

    private const MAX_SERVICE_RUPEES = 42949672;

    private const YES_NO = 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE';

    protected function importRules(): array
    {
        $money = ['nullable', 'numeric', 'min:0', 'max:'.self::MAX_SERVICE_RUPEES];
        $longest = SaveServicePackageAction::MAX_DURATION_MINUTES;

        return [
            'subcategory' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash'],
            'price_rupees' => ['required', 'numeric', 'min:1', 'max:'.self::MAX_SERVICE_RUPEES],
            'compare_at_rupees' => [...$money, 'gt:price_rupees'],
            'duration_min_minutes' => ['required', 'integer', 'min:15', 'max:'.$longest],
            'duration_max_minutes' => ['required', 'integer', 'gte:duration_min_minutes', 'max:'.$longest],
            'serves_at_customer' => ['nullable', self::YES_NO],
            'serves_at_provider' => ['nullable', self::YES_NO],
            'visit_fee_rupees' => $money,
            'is_in_stock' => ['nullable', self::YES_NO],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'subcategory.required' => 'Every row needs a subcategory: the name of a subcategory of your category.',
            'name.required' => 'Every row needs a service name.',
            'slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'price_rupees.required' => 'Every row needs a starting price in rupees.',
            'price_rupees.numeric' => 'The price must be a number, such as 499 or 499.50.',
            'price_rupees.min' => 'Enter a price of at least 1 rupee.',
            'compare_at_rupees.gt' => 'The original price must be higher than the starting price.',
            'duration_min_minutes.required' => 'Give the shortest time in minutes, such as 60.',
            'duration_min_minutes.min' => 'The shortest time must be at least 15 minutes.',
            'duration_max_minutes.required' => 'Give the longest time in minutes, such as 90.',
            'duration_max_minutes.gte' => 'The longest time cannot be shorter than the shortest time.',
            'duration_max_minutes.max' => 'The longest time cannot exceed 24 hours.',
            'visit_fee_rupees.numeric' => 'The visit fee must be a number, such as 49.',
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $sellerId = (int) $this->store()->id;

        // One row at a time from the kit, each in its own transaction.
        foreach ($rows as $row) {
            $this->importServiceRow($row, $sellerId);
        }

        return count($rows);
    }

    /** Error files sit in the store's own folder: only its owner and staff open this list. */
    protected function importErrorFolder(): string
    {
        return 'store-'.$this->store()->id;
    }

    /** @param  array<string, mixed>  $row */
    private function importServiceRow(array $row, int $sellerId): void
    {
        $slug = trim((string) ($row['slug'] ?? ''));
        $existing = $slug === '' ? null : app(ItemRepositoryContract::class)->findBySlug($sellerId, $slug);

        if ($existing !== null && ($existing->kind !== ItemKind::Service || $existing->parent_item_id !== null)) {
            throw new RuntimeException("\"{$slug}\" is not one of your services.");
        }

        $data = ItemData::fromArray([
            // Never from the file: this line keeps the import inside the store.
            'seller_id' => $sellerId,
            'kind' => ItemKind::Service,
            'category_id' => $this->subcategoryIdForName((string) $row['subcategory']),
            'name' => $row['name'],
            'slug' => $existing?->slug ?? app(ItemSlug::class)->free($slug !== '' ? $slug : (string) $row['name'], $sellerId),
            'unit_label' => 'service',
            // Not in the sheet, so an update keeps what the form saved.
            'description' => $existing?->description,
            'image_path' => $existing?->image_path,
            'price_rupees' => $row['price_rupees'],
            'is_in_stock' => $this->yes($row['is_in_stock'] ?? '', true),
        ]);

        $publish = app(PublishOwnItemAction::class);
        $saved = $publish->handle(app(UpsertItemAction::class)->handle($data, $existing), auth()->user());

        try {
            app(SaveServiceDetailsAction::class)->handle($saved, ServiceDetailsData::fromArray([
                ...$row,
                'serves_at_customer' => $this->yes($row['serves_at_customer'] ?? '', $existing?->serves_at_customer ?? true),
                'serves_at_provider' => $this->yes($row['serves_at_provider'] ?? '', (bool) ($existing?->serves_at_provider ?? false)),
            ]));
        } catch (BookingBlockedException $e) {
            throw new RuntimeException($e->getMessage(), 0, $e);
        }
    }

    /**
     * "Download sample": two services that pass this import's rules.
     *
     * @return list<array<string, string>>
     */
    private function ownServiceSample(): array
    {
        $subcategory = $this->sampleSubcategoryName('Home Cleaning');

        return [
            ['subcategory' => $subcategory, 'name' => 'Full Home Deep Cleaning', 'slug' => 'full-home-deep-cleaning',
                'price_rupees' => '2499', 'compare_at_rupees' => '2999', 'duration_min_minutes' => '180',
                'duration_max_minutes' => '240', 'serves_at_customer' => 'yes', 'serves_at_provider' => 'no',
                'visit_fee_rupees' => '0', 'is_in_stock' => 'yes'],
            ['subcategory' => $subcategory, 'name' => 'Sofa Shampoo Cleaning (5 seats)', 'slug' => 'sofa-shampoo-cleaning',
                'price_rupees' => '899.00', 'duration_min_minutes' => '60', 'duration_max_minutes' => '90',
                'serves_at_customer' => 'yes', 'serves_at_provider' => 'no', 'visit_fee_rupees' => '49', 'is_in_stock' => 'yes'],
        ];
    }

    /** @var array<string, string> */
    private const SAMPLE_NOTES = [
        'subcategory' => 'Name of a subcategory of your marketplace category (ask ZooneOne to add one).',
        'slug' => 'An existing slug updates that service; blank makes one from the name.',
        'duration_min_minutes' => 'Shortest time the service takes, in minutes (15 or more).',
        'duration_max_minutes' => 'Longest time, in minutes; not less than the shortest.',
    ];

    /** A blank cell keeps the given default. */
    private function yes(mixed $value, bool $default): bool
    {
        $value = strtolower(trim((string) $value));

        return $value === '' ? $default : in_array($value, ['1', 'yes', 'true'], true);
    }
}
