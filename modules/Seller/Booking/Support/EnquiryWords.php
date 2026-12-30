<?php

declare(strict_types=1);

namespace Modules\Seller\Booking\Support;

use App\Enums\BusinessType;
use App\Livewire\Crud\Config\Column;

/**
 * The enquiry inbox for each business type: which columns say what was asked,
 * and its place in the menu. A service store's is as it always was.
 */
final readonly class EnquiryWords
{
    /** @param  list<Column>  $columns  between Customer and Asked */
    private function __construct(
        public array $columns,
        public string $searchPlaceholder,
        /** @var list<array{label: string, route?: string}> above "Enquiries" */
        public array $breadcrumbs = [],
    ) {}

    public static function for(BusinessType $type): self
    {
        return match ($type) {
            BusinessType::MarketYard => new self([
                Column::text('product_label', 'Product')->clamp()->searchableOn('traderProduct.name'),
                Column::text('quantity', 'Quantity')->searchable(),
                Column::text('grade', 'Grade')->searchable(),
                Column::text('place', 'Place')->searchable(),
                Column::text('message', 'Note')->searchable(),
            ], 'Customer, product, quantity, place or note…'),
            BusinessType::PetrolPump => new self([
                Column::text('message', 'Question')->searchable(),
            ], 'Customer or question…'),
            default => new self([
                Column::text('item.name', 'Service')->clamp()->searchable(),
                Column::text('message', 'Question')->searchable(),
            ], 'Customer, service or question…', [['label' => 'Bookings', 'route' => 'seller.booking.index']]),
        };
    }
}
