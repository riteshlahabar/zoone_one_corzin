<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Point 9 / answer 2: publishing moved from each listing to its store. A
 * listing a seller had unpublished (Draft, or the old review queue) becomes a
 * complete listing that is switched off — "Unavailable" — so nothing that was
 * hidden from customers becomes visible. A variable product without any
 * variation, or a row filed under no subcategory, stays a Draft (incomplete).
 * Variations and packages follow their product.
 */
return new class extends Migration
{
    public function up(): void
    {
        $complete = DB::table('items as i')
            ->whereNull('i.parent_item_id')
            ->whereIn('i.status', ['draft', 'pending_review'])
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('categories as c')
                ->whereColumn('c.id', 'i.category_id')->whereNotNull('c.parent_id'))
            ->where(fn ($q) => $q->where('i.product_type', '!=', 'variable')
                ->orWhereExists(fn ($v) => $v->select(DB::raw(1))->from('items as v')->whereColumn('v.parent_item_id', 'i.id')))
            ->pluck('i.id');

        foreach ($complete->chunk(500) as $ids) {
            DB::table('items')->whereIn('id', $ids->all())->update([
                'status' => 'published', 'is_in_stock' => false, 'updated_at' => now(),
            ]);
            DB::table('items')->whereIn('parent_item_id', $ids->all())->update(['status' => 'published']);
        }
    }

    public function down(): void
    {
        // One-way: which published rows were drafts before cannot be told apart
        // afterwards. The pre-migration backup holds the earlier state.
    }
};
