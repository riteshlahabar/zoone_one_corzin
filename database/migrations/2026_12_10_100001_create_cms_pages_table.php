<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-written content pages served at /page/{slug}. The body is HTML that
 * App\Support\HtmlSanitizer cleans on every render, so what is stored here is
 * never trusted output.
 *
 * The five pages every marketplace footer needs are inserted with placeholder
 * text; admin replaces the wording before launch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 120);
            $table->string('slug', 120)->unique();
            $table->longText('body');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        $now = now();
        $placeholder = fn (string $title): string => '<p>This is placeholder text for the '.e($title).' page. '
            .'Replace it from Admin &rarr; Content pages before launch.</p>'
            .'<h2>Contact</h2><p>Questions about this page can be sent to our support team.</p>';

        DB::table('cms_pages')->insert(array_map(fn (array $p): array => $p + [
            'body' => $placeholder($p['title']),
            'is_published' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], [
            ['title' => 'Terms & Conditions', 'slug' => 'terms-and-conditions'],
            ['title' => 'Privacy Policy', 'slug' => 'privacy-policy'],
            ['title' => 'Refund Policy', 'slug' => 'refund-policy'],
            ['title' => 'About Us', 'slug' => 'about-us'],
            ['title' => 'Seller Terms', 'slug' => 'seller-terms'],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_pages');
    }
};
