<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Marketplace Management → Selling Units: what a seller picks from.
 *
 * items.unit_label stays the text customers read ("500 g"). Beside it,
 * unit_quantity ("500") and selling_unit_id say what it was made of, so the
 * form can open it again and a unit in use cannot be deleted. Both are null
 * on services, variations, products with variations and older free text.
 *
 * Existing simple products whose text is exactly "<number> <known unit>" are
 * linked. unit_label itself is never written here.
 */
return new class extends Migration
{
    private const UNITS = [
        ['Kilogram', 'kg', 'both'],
        ['Gram', 'g', 'both'],
        ['Litre', 'litre', 'both'],
        ['Millilitre', 'ml', 'both'],
        ['Piece', 'piece', 'both'],
        ['Packet', 'packet', 'both'],
        ['Box', 'box', 'both'],
        ['Bottle', 'bottle', 'both'],
        ['Dozen', 'dozen', 'product'],
        ['Plate', 'plate', 'food'],
        ['Bowl', 'bowl', 'food'],
        ['Glass', 'glass', 'food'],
        ['Cup', 'cup', 'food'],
    ];

    /** Other spellings in older labels => the short name they mean. */
    private const ALIASES = [
        'kgs' => 'kg', 'gm' => 'g', 'gms' => 'g', 'l' => 'litre', 'ltr' => 'litre', 'litres' => 'litre',
        'pc' => 'piece', 'pcs' => 'piece', 'pieces' => 'piece', 'pkt' => 'packet', 'packets' => 'packet',
        'boxes' => 'box', 'bottles' => 'bottle', 'plates' => 'plate', 'bowls' => 'bowl', 'glasses' => 'glass', 'cups' => 'cup',
    ];

    public function up(): void
    {
        Schema::create('selling_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->string('short_name', 20)->unique();
            $table->string('used_for', 10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('selling_units')->insert(array_map(fn (array $unit): array => [
            'name' => $unit[0], 'short_name' => $unit[1], 'used_for' => $unit[2],
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], self::UNITS));

        Schema::table('items', function (Blueprint $table): void {
            $table->decimal('unit_quantity', 8, 3)->nullable()->after('unit_label');
            $table->foreignId('selling_unit_id')->nullable()->after('unit_quantity')->constrained()->restrictOnDelete();
        });

        $this->linkOlderLabels();
    }

    public function down(): void
    {
        // Only the links go: what customers read is in unit_label.
        Schema::table('items', function (Blueprint $table): void {
            $table->dropForeign(['selling_unit_id']);
        });
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['unit_quantity', 'selling_unit_id']);
        });

        Schema::dropIfExists('selling_units');
    }

    private function linkOlderLabels(): void
    {
        $ids = DB::table('selling_units')->pluck('id', 'short_name')->all();

        DB::table('items')->select(['id', 'unit_label'])
            ->where('kind', 'product')->where('product_type', 'simple')
            ->whereNull('parent_item_id')->where('unit_label', '!=', '')
            ->chunkById(1000, function (Collection $items) use ($ids): void {
                $same = [];

                foreach ($items as $item) {
                    if (($link = $this->linkFor((string) $item->unit_label, $ids)) !== null) {
                        $same[implode('|', $link)][] = $item->id;
                    }
                }

                foreach ($same as $link => $itemIds) {
                    [$quantity, $unitId] = explode('|', (string) $link);
                    DB::table('items')->whereIn('id', $itemIds)
                        ->update(['unit_quantity' => $quantity, 'selling_unit_id' => (int) $unitId]);
                }
            });
    }

    /**
     * @param  array<string, int>  $ids
     * @return array{0: string, 1: int}|null
     */
    private function linkFor(string $label, array $ids): ?array
    {
        if (preg_match('/^(\d{1,5}(?:\.\d{1,3})?)\s+([a-z]+)$/iD', trim($label), $parts) !== 1
            || trim($parts[1], '0.') === '') {
            return null;
        }

        $word = strtolower($parts[2]);
        $id = $ids[self::ALIASES[$word] ?? $word] ?? null;

        return $id === null ? null : [$parts[1], (int) $id];
    }
};
