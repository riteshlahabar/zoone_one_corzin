<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where a store sells: whole states, whole cities (districts), or single
 * pincodes. All India is `sellers.covers_all_india`; the shop's own pincode
 * is always covered and needs no row.
 *
 * Every row carries `state`, a city row also `city`, a pincode row also
 * `pincode` — copied from the pincode master, so a lookup is a plain equality
 * on indexed columns. City names repeat across states (Aurangabad), which is
 * why a city is always matched together with its state.
 *
 * Existing stores served a radius around their shop. So that none of them
 * vanishes from the storefront overnight, each one is given its own city —
 * the nearest honest equivalent of the old default 5 km zone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_coverages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('level', 8);
            $table->string('state', 80);
            $table->string('city', 80)->nullable();
            $table->char('pincode', 6)->nullable();
            $table->timestamps();

            $table->index(['state', 'city', 'level']);
            $table->index(['pincode', 'level']);
        });

        Schema::table('pincodes', function (Blueprint $table): void {
            $table->index(['state', 'city']);
        });

        $this->giveExistingStoresTheirCity();
    }

    public function down(): void
    {
        Schema::table('pincodes', function (Blueprint $table): void {
            $table->dropIndex(['state', 'city']);
        });

        Schema::dropIfExists('seller_coverages');
    }

    private function giveExistingStoresTheirCity(): void
    {
        DB::table('sellers')
            ->select('id', 'city', 'state')
            ->orderBy('id')
            ->lazyById()
            ->each(function (object $seller): void {
                $known = DB::table('pincodes')
                    ->where('state', $seller->state)
                    ->where('city', $seller->city)
                    ->exists();

                if (! $known) {
                    return;
                }

                DB::table('seller_coverages')->insert([
                    'seller_id' => $seller->id,
                    'level' => 'city',
                    'state' => $seller->state,
                    'city' => $seller->city,
                    'pincode' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }
};
