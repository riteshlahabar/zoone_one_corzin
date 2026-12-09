<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The host caches /assets for 7 days. The shell's CSS and JS carry ?v=<mtime>
 * so a deploy reaches browsers at once instead of a week later.
 *
 *   php artisan test --testsuite=Smoke --filter=StorefrontAssetVersionSmokeTest
 */
final class StorefrontAssetVersionSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_shell_assets_are_versioned_by_mtime(): void
    {
        $response = $this->get('/')->assertOk();

        foreach (['tokens.css', 'chrome.css', 'chrome.js'] as $file) {
            $mtime = filemtime(public_path("assets/customer/{$file}"));
            $response->assertSee("assets/customer/{$file}?v={$mtime}", false);
        }
    }
}
