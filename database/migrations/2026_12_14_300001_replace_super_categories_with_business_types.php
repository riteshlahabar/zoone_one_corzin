<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Decisions #49, #61–#64: two category levels only. The business type
 * (product, food, service) moves onto each marketplace category and its
 * subcategories inherit it; the super-category level is removed.
 *
 * - A category's type comes from its old super category and, where that was
 *   "Both" or unclear, from what its listings actually are. A category that
 *   still cannot be decided is left without a type (listed when this runs);
 *   sellers cannot use it until the admin sets one.
 * - A commission slab limited to a super category is limited to that business
 *   type instead; the type's default commission is its shared slab.
 * - A store without its own minimum order gets the old super-category minimum.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t): void {
            $t->string('business_type', 10)->nullable()->after('parent_id');
        });
        Schema::table('commission_slabs', function (Blueprint $t): void {
            $t->string('business_type', 10)->nullable()->after('name');
        });

        $supers = DB::table('super_categories')->get()->keyBy('id');
        $unclear = [];

        foreach (DB::table('categories')->whereNull('parent_id')->get() as $category) {
            $type = $this->typeFor($category, $supers->get($category->super_category_id));
            if ($type === null) {
                $unclear[] = "#{$category->id} {$category->name}";
            }
            DB::table('categories')->where('id', $category->id)->update(['business_type' => $type]);
        }

        foreach ($supers as $super) {
            DB::table('commission_slabs')->where('super_category_id', $super->id)
                ->update(['business_type' => in_array($super->type, ['product', 'service'], true) ? $super->type : null]);

            if ((float) $super->min_order > 0) {
                DB::table('sellers')->where('super_category_id', $super->id)->whereNull('min_order')
                    ->update(['min_order' => $super->min_order]);
            }
        }

        $this->dedupeCategorySlugs();

        Schema::table('categories', function (Blueprint $t): void {
            $t->dropForeign(['super_category_id']);
            $t->dropUnique(['super_category_id', 'slug']);
            $t->dropIndex(['super_category_id', 'parent_id', 'sort_order']);
            $t->dropColumn('super_category_id');
            $t->unique('slug');
            $t->index(['business_type', 'parent_id', 'sort_order']);
        });
        Schema::table('sellers', function (Blueprint $t): void {
            $t->dropForeign(['super_category_id']);
            $t->dropIndex(['super_category_id', 'status']);
            $t->dropColumn('super_category_id');
        });
        Schema::table('commission_slabs', function (Blueprint $t): void {
            $t->dropForeign(['super_category_id']);
            $t->dropIndex('commission_slabs_lookup_index');
            $t->dropColumn('super_category_id');
            $t->index(['business_type', 'seller_id', 'effective_from'], 'commission_slabs_lookup_index');
        });
        Schema::dropIfExists('super_categories');

        if ($unclear !== [] && app()->runningInConsole()) {
            fwrite(STDOUT, '  Set a business type in Admin › Categories for: '.implode(', ', $unclear).PHP_EOL);
        }
    }

    /** product, food or service; null when the data does not say. */
    private function typeFor(object $category, ?object $super): ?string
    {
        $ids = DB::table('categories')->where('parent_id', $category->id)->pluck('id')->push($category->id);
        $items = DB::table('items')->whereIn('category_id', $ids)->whereNull('parent_item_id');
        $found = array_values(array_filter([
            (clone $items)->where('kind', 'product')->where(fn ($q) => $q->whereNull('food_type')->orWhere('food_type', 'na'))->exists() ? 'product' : null,
            (clone $items)->where('kind', 'product')->whereNotNull('food_type')->where('food_type', '!=', 'na')->exists() ? 'food' : null,
            (clone $items)->where('kind', 'service')->exists() ? 'service' : null,
        ]));

        if (count($found) === 1) {
            return $found[0];
        }

        if ($found === [] && $super !== null) {
            return match ($super->type) {
                'product' => $super->uses_food_type ? 'food' : 'product',
                'service' => 'service',
                default => null,
            };
        }

        return null;
    }

    private function dedupeCategorySlugs(): void
    {
        $duplicates = DB::table('categories')->select('slug')->groupBy('slug')->havingRaw('COUNT(*) > 1')->pluck('slug');

        foreach ($duplicates as $slug) {
            DB::table('categories')->where('slug', $slug)->orderBy('id')->skip(1)->take(PHP_INT_MAX)->get()
                ->each(fn ($c) => DB::table('categories')->where('id', $c->id)->update(['slug' => $slug.'-'.$c->id]));
        }
    }

    public function down(): void
    {
        Schema::create('super_categories', function (Blueprint $t): void {
            $t->id();
            $t->string('type', 10)->nullable()->unique();
            $t->string('name', 120);
            $t->string('slug', 140)->unique();
            $t->string('icon', 80)->default('grid');
            $t->string('accent_colour', 7)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('display_mode', 20)->default('item-first');
            $t->string('delivery_type', 10)->default('both');
            $t->boolean('requires_prescription')->default(false);
            $t->boolean('allows_subscription')->default(false);
            $t->boolean('uses_food_type')->default(false);
            $t->string('handler_key', 60)->default('generic');
            $t->foreignId('default_commission_slab_id')->nullable()->constrained('commission_slabs')->nullOnDelete();
            $t->string('image_path')->nullable();
            $t->decimal('min_order', 12, 2)->default(0);
            $t->timestamps();
        });
        foreach ([['product', 'Product', 1, false], ['service', 'Services', 2, false], ['both', 'Both', 3, false]] as [$type, $name, $order]) {
            DB::table('super_categories')->insert(['type' => $type, 'name' => $name, 'slug' => strtolower($name), 'sort_order' => $order, 'created_at' => now(), 'updated_at' => now()]);
        }
        $idOf = fn (?string $type) => DB::table('super_categories')->where('type', $type === 'service' ? 'service' : 'product')->value('id');

        Schema::table('categories', function (Blueprint $t): void {
            $t->dropIndex(['business_type', 'parent_id', 'sort_order']);
            $t->dropUnique(['slug']);
            $t->foreignId('super_category_id')->nullable()->after('id')->constrained();
        });
        foreach (DB::table('categories')->whereNull('parent_id')->get() as $c) {
            DB::table('categories')->where('id', $c->id)->orWhere('parent_id', $c->id)->update(['super_category_id' => $idOf($c->business_type)]);
        }
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('business_type'));

        Schema::table('sellers', fn (Blueprint $t) => $t->foreignId('super_category_id')->nullable()->after('user_id')->constrained());
        Schema::table('commission_slabs', function (Blueprint $t): void {
            $t->dropIndex('commission_slabs_lookup_index');
            $t->foreignId('super_category_id')->nullable()->after('name')->constrained();
            $t->dropColumn('business_type');
        });
    }
};
