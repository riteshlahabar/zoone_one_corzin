<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\BusinessType;
use App\Models\Item;
use App\Support\SellingUnits\UnitChoices;
use App\Support\SellingUnits\UnitOfSale;
use RuntimeException;

/** The "Selling unit" cell of a product row: "500 g" as a quantity and a unit admin offers. */
trait ReadsImportedUnit
{
    /** @return array{unit_label: string, unit_quantity: ?string, selling_unit_id: ?int} */
    private function importedUnit(string $text, ?Item $existing): array
    {
        $text = trim($text);

        // A price sheet sent back: an older text on it is not judged again.
        if ($existing !== null && $text === trim((string) $existing->unit_label)) {
            return UnitOfSale::keptFrom($existing)->toInput();
        }

        $choices = app(UnitChoices::class);
        $type = $this->foodStore() ? BusinessType::Food : BusinessType::Product;
        $unit = $choices->read($type, $text, $existing === null ? [] : [$existing]);

        return $unit?->toInput() ?? throw new RuntimeException(
            "\"{$text}\" is not a selling unit you can use. Write a quantity above 0 (at most 3 decimals) and one of these units: "
            .(implode(', ', $choices->shortNames($type)) ?: 'none yet, ask ZooneOne to add one').'.',
        );
    }
}
