<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An enquiry may be about a service (`item_id`, as before) or to a petrol pump
 * or trader itself. A trader's names a product of theirs, or none for "Other /
 * Multiple products", and a quantity; `message` is then the optional note.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->unsignedBigInteger('item_id')->nullable()->change();
            $table->text('message')->nullable()->change();
            $table->foreignId('trader_product_id')->nullable()->after('item_id')->constrained()->nullOnDelete();
            $table->string('quantity', 60)->nullable()->after('trader_product_id');
            $table->string('grade', 60)->nullable()->after('quantity');
            $table->string('place', 120)->nullable()->after('grade');
        });
    }

    public function down(): void
    {
        DB::table('enquiries')->whereNull('item_id')->delete();

        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('trader_product_id');
            $table->dropColumn(['quantity', 'grade', 'place']);
            $table->unsignedBigInteger('item_id')->nullable(false)->change();
            $table->text('message')->nullable(false)->change();
        });
    }
};
