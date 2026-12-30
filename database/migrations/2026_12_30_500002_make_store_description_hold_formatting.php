<?php

declare(strict_types=1);

use App\Support\StoreDescription;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A store's description now has formatting (App\Support\StoreDescription), so
 * its 1000 characters need more room. Older plain text is read as it is.
 *
 * down() turns formatted ones back into plain text: the old column is too short
 * for the tags, and the old pages would print them.
 */
return new class extends Migration
{
    private const OLD_LENGTH = 1000;

    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->text('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('sellers')->where('description', 'like', '%<%')->select(['id', 'description'])
            ->eachById(fn (object $store) => DB::table('sellers')->where('id', $store->id)->update([
                'description' => mb_substr(StoreDescription::plain($store->description), 0, self::OLD_LENGTH),
            ]));

        Schema::table('sellers', function (Blueprint $table): void {
            $table->string('description', self::OLD_LENGTH)->nullable()->change();
        });
    }
};
