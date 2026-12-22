<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tick on a cart line: whether the customer is buying it in the next
 * checkout. Unticked lines stay in the cart for later.
 *
 * Add-only, defaulting to ticked, so every basket that existed before this
 * still checks out exactly as it did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_lines', function (Blueprint $table): void {
            $table->boolean('selected')->default(true)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('cart_lines', function (Blueprint $table): void {
            $table->dropColumn('selected');
        });
    }
};
