<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aadhaar and PAN are now uploaded one side per file. Every existing paper
 * becomes the front, verification kept, so nothing is lost; the seller is
 * then asked for the back alone.
 */
return new class extends Migration
{
    /** @var array<string, string> old type => new type */
    private const MAP = [
        'aadhaar' => 'aadhaar_front',
        'pan_card' => 'pan_card_front',
        'pan' => 'pan_card_front',
    ];

    public function up(): void
    {
        foreach (self::MAP as $old => $new) {
            DB::table('seller_documents')->where('type', $old)->update(['type' => $new]);
        }
    }

    public function down(): void
    {
        DB::table('seller_documents')->where('type', 'aadhaar_front')->update(['type' => 'aadhaar']);
        DB::table('seller_documents')->where('type', 'pan_card_front')->update(['type' => 'pan_card']);
        DB::table('seller_documents')->whereIn('type', ['aadhaar_back', 'pan_card_back'])->delete();
    }
};
