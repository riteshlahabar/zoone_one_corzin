<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The single opens_at / closes_at window becomes seven weekly rows, then the
 * two columns go. Row by row through the query builder: copying columns in
 * one statement needs DB::raw(), and this project writes no raw SQL.
 *
 * down() restores the columns from each store's Monday row.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('sellers')
            ->select('id', 'opens_at', 'closes_at')
            ->orderBy('id')
            ->lazyById()
            ->each(function (object $seller): void {
                $now = now();
                $rows = [];

                foreach (range(1, 7) as $weekday) {
                    $rows[] = [
                        'seller_id' => $seller->id,
                        'weekday' => $weekday,
                        'opens_at' => $seller->opens_at ?? '09:00:00',
                        'closes_at' => $seller->closes_at ?? '21:00:00',
                        'is_closed' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('seller_weekly_hours')->insertOrIgnore($rows);
            });

        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn(['opens_at', 'closes_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->time('opens_at')->default('09:00:00');
            $table->time('closes_at')->default('21:00:00');
        });

        DB::table('seller_weekly_hours')
            ->where('weekday', 1)
            ->orderBy('id')
            ->lazyById()
            ->each(fn (object $day) => DB::table('sellers')
                ->where('id', $day->seller_id)
                ->update(['opens_at' => $day->opens_at, 'closes_at' => $day->closes_at]));
    }
};
