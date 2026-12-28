<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The IST calendar day the "Add your first offer" popup was last shown for this
 * store; null until then. It keeps the popup to once a day on every device.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->date('offer_prompted_on')->nullable()->after('last_active_at');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table): void {
            $table->dropColumn('offer_prompted_on');
        });
    }
};
