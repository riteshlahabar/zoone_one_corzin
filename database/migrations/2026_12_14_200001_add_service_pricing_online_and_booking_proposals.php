<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Decisions #54–#56: a service's pricing type (fixed, starting from, request
 * quotation), an Online service location, and the seller's proposal of
 * another time or a revised price that the customer confirms. Existing
 * services keep their "starting price" meaning.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('price_type', 16)->default('starting_from')->after('product_type');
            $table->boolean('serves_online')->default(false)->after('serves_at_provider');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('proposed_starts_at')->nullable()->after('reschedule_note');
            $table->decimal('proposed_price', 12, 2)->nullable()->after('proposed_starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('items', fn (Blueprint $t) => $t->dropColumn(['price_type', 'serves_online']));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['proposed_starts_at', 'proposed_price']));
    }
};
